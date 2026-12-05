const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const baseUrl = new URL(process.env.BASE_URL || 'https://www.grmgarments.com/');
const allowedHosts = new Set([
    'localhost',
    '127.0.0.1',
    '::1',
    'grmgarments.com',
    'www.grmgarments.com'
]);
const liveHosts = new Set(['grmgarments.com', 'www.grmgarments.com']);

function getImagePath() {
    const explicitImage = process.env.PRODUCT_IMAGE;
    if (explicitImage) {
        const imagePath = path.resolve(explicitImage);
        if (!fs.existsSync(imagePath) || !fs.statSync(imagePath).isFile() ||
            !/\.(jpe?g|png|webp|gif)$/i.test(imagePath)) {
            throw new Error(`PRODUCT_IMAGE must be a supported image file: ${imagePath}`);
        }
        return imagePath;
    }

    const imageDir = path.resolve(
        process.env.PRODUCT_IMAGE_DIR || path.join(__dirname, '..', 'images')
    );
    if (!fs.existsSync(imageDir) || !fs.statSync(imageDir).isDirectory()) {
        throw new Error(`Image folder does not exist: ${imageDir}`);
    }

    const imageFiles = fs.readdirSync(imageDir)
        .filter((file) => /\.(jpe?g|png|webp|gif)$/i.test(file))
        .sort()
        .map((file) => path.join(imageDir, file));

    if (imageFiles.length !== 1) {
        throw new Error(
            `Expected exactly one image in ${imageDir}, found ${imageFiles.length}. ` +
            'Set PRODUCT_IMAGE to the specific image file to use.'
        );
    }
    return imageFiles[0];
}

function normalizeText(text) {
    return text.toLowerCase().replace(/[^a-z0-9]/g, '');
}

function slugify(text) {
    return text.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
}

async function selectOptionByName(select, requestedName, aliases = []) {
    const options = await select.locator('option').evaluateAll((items) =>
        items.map((option) => ({
            value: option.value,
            text: option.textContent.trim()
        }))
    );
    const searchNames = [requestedName, ...aliases].map(normalizeText);
    const match = options.find((option) => {
        const text = normalizeText(option.text);
        return option.value && searchNames.some((name) => text === name);
    }) || options.find((option) => {
        const text = normalizeText(option.text);
        return option.value && searchNames.some((name) => text.includes(name));
    });

    if (!match) {
        throw new Error(
            `Could not find "${requestedName}" in "${await select.getAttribute('name')}". ` +
            `Available options: ${options.map((option) => option.text).filter(Boolean).join(', ')}`
        );
    }
    await select.selectOption(match.value);
}

async function ensureCategory(page, categoryName) {
    await page.goto(new URL('/admin/catalog/categories', baseUrl).toString(), {
        waitUntil: 'domcontentloaded'
    });

    const categoryNames = await page.locator('tbody tr td:nth-child(3) .font-semibold').allTextContents();
    if (categoryNames.some((name) => normalizeText(name) === normalizeText(categoryName))) {
        console.log(`Category "${categoryName}" already exists.`);
        return;
    }

    await page.getByRole('button', { name: 'Add Category' }).click();
    const form = page.locator('#add-modal form');
    await form.locator('input[name="name"]').fill(categoryName);
    await form.locator('input[name="slug"]').fill(slugify(categoryName));
    await form.locator('select[name="status"]').selectOption('active');
    await form.getByRole('button', { name: 'Save Category' }).click();

    const createdNames = await page.locator('tbody tr td:nth-child(3) .font-semibold').allTextContents();
    if (!createdNames.some((name) => normalizeText(name) === normalizeText(categoryName))) {
        const errorMessage = await page.locator('.bg-red-50').first().textContent().catch(() => '');
        throw new Error(`Could not create category "${categoryName}". ${errorMessage || ''}`.trim());
    }
    console.log(`Created category "${categoryName}".`);
}

async function ensureSubcategory(page, categoryName, subcategoryName) {
    await page.goto(new URL('/admin/catalog/subcategories', baseUrl).toString(), {
        waitUntil: 'domcontentloaded'
    });

    const exists = await page.locator('tbody tr.data-row').evaluateAll((rows, names) =>
        rows.some((row) => {
            const parent = row.getAttribute('data-parent') || '';
            const name = row.querySelector('td:nth-child(3) .font-semibold')?.textContent || '';
            const normalize = (value) => value.toLowerCase().replace(/[^a-z0-9]/g, '');
            return normalize(parent) === normalize(names.category) &&
                normalize(name) === normalize(names.subcategory);
        }),
    { category: categoryName, subcategory: subcategoryName });

    if (exists) {
        console.log(`Subcategory "${subcategoryName}" already exists under "${categoryName}".`);
        return;
    }

    await page.getByRole('button', { name: 'Add Sub-Category' }).click();
    const form = page.locator('#add-modal form');
    await selectOptionByName(form.locator('select[name="category_id"]'), categoryName);
    await form.locator('input[name="name"]').fill(subcategoryName);
    await form.locator('input[name="slug"]').fill(slugify(subcategoryName));
    await form.locator('select[name="status"]').selectOption('active');
    await form.getByRole('button', { name: 'Save Subcategory' }).click();

    const created = await page.locator('tbody tr.data-row').evaluateAll((rows, names) =>
        rows.some((row) => {
            const parent = row.getAttribute('data-parent') || '';
            const name = row.querySelector('td:nth-child(3) .font-semibold')?.textContent || '';
            const normalize = (value) => value.toLowerCase().replace(/[^a-z0-9]/g, '');
            return normalize(parent) === normalize(names.category) &&
                normalize(name) === normalize(names.subcategory);
        }),
    { category: categoryName, subcategory: subcategoryName });
    if (!created) {
        const errorMessage = await page.locator('.bg-red-50').first().textContent().catch(() => '');
        throw new Error(
            `Could not create subcategory "${subcategoryName}" under "${categoryName}". ${errorMessage || ''}`.trim()
        );
    }
    console.log(`Created subcategory "${subcategoryName}" under "${categoryName}".`);
}

async function launchBrowser() {
    try {
        return await chromium.launch({ channel: 'chrome', headless: false });
    } catch (chromeError) {
        try {
            return await chromium.launch({ channel: 'msedge', headless: false });
        } catch (edgeError) {
            throw new Error(
                `Could not launch Chrome (${chromeError.message}) or Edge (${edgeError.message}).`
            );
        }
    }
}

async function run() {
    const email = process.env.ADMIN_EMAIL;
    const password = process.env.ADMIN_PASSWORD;
    const isLive = liveHosts.has(baseUrl.hostname.toLowerCase());

    if (!allowedHosts.has(baseUrl.hostname.toLowerCase())) {
        throw new Error(`Refusing to send credentials to unapproved host: ${baseUrl.hostname}`);
    }
    if (isLive && (baseUrl.protocol !== 'https:' || process.env.ALLOW_LIVE_WRITES !== '1')) {
        throw new Error(
            'Live catalog writes are disabled. Use HTTPS and set ALLOW_LIVE_WRITES=1 ' +
            'only when you intend to create catalog data on the live site.'
        );
    }
    if (!email || !password) {
        throw new Error('Set ADMIN_EMAIL and ADMIN_PASSWORD in the environment.');
    }

    const imagePath = getImagePath();
    const productName = process.env.PRODUCT_NAME || 'testing';
    const categoryName = process.env.PRODUCT_CATEGORY || 'maternity3';
    const subcategoryName = process.env.PRODUCT_SUBCATEGORY || 'women';

    console.log(`Starting product creation test against ${baseUrl.origin}`);
    console.log(`Using image: ${imagePath}`);

    const browser = await launchBrowser();
    try {
        const context = await browser.newContext();
        const page = await context.newPage();

        await page.goto(new URL('/login', baseUrl).toString(), { waitUntil: 'domcontentloaded' });
        await page.locator('input[name="email"]').fill(email);
        await page.locator('input[name="password"]').fill(password);
        await page.getByRole('button', { name: 'Sign in' }).click();
        await page.waitForURL((url) => url.pathname.startsWith('/admin/'), { timeout: 15000 });

        await ensureCategory(page, categoryName);
        await ensureSubcategory(page, categoryName, subcategoryName);

        await page.goto(new URL('/admin/catalog/products/create', baseUrl).toString(), {
            waitUntil: 'domcontentloaded'
        });
        const productForm = page.locator('#product-create-form');
        await productForm.waitFor();

        await productForm.locator('input[name="name"]').fill(productName);
        await productForm.locator('select[name="status"]').selectOption('draft');
        await productForm.locator('input[name="moq_override"]').fill(process.env.PRODUCT_MOQ || '1');
        await productForm.locator('textarea[name="description"]').fill(
            process.env.PRODUCT_DESCRIPTION || 'Automated test product; kept as a draft.'
        );

        const categorySelect = productForm.locator('select[name="category_id"]');
        await selectOptionByName(categorySelect, categoryName);

        const subcategorySelect = productForm.locator('select[name="sub_category_id"]');
        await page.waitForFunction(() => {
            const form = document.querySelector('#product-create-form');
            const select = form && form.querySelector('select[name="sub_category_id"]');
            return select && !select.disabled && !Array.from(select.options)
                .some((option) => option.textContent.trim() === 'Loading...');
        });
        await selectOptionByName(subcategorySelect, subcategoryName);

        await productForm.locator('#no_attributes_checkbox').check();
        const variantCard = productForm.locator('.variant-card-container').first();
        await variantCard.waitFor({ state: 'visible' });
        await variantCard.locator('input[name$="[base_price]"]').fill(
            process.env.PRODUCT_PRICE || '100'
        );
        await variantCard.locator('input[name$="[inventory]"]').fill(
            process.env.PRODUCT_INVENTORY || '0'
        );
        await variantCard.locator('input[name$="[weight]"]').fill(
            process.env.PRODUCT_WEIGHT_KG || '0.1'
        );

        await productForm.getByRole('button', { name: 'Select Media' }).click();
        const uploadResponsePromise = page.waitForResponse((response) =>
            response.url().includes('/admin/media/upload') && response.request().method() === 'POST'
        );
        await page.locator('#media-modal-upload').setInputFiles(imagePath);
        const uploadResponse = await uploadResponsePromise;
        const uploadResult = await uploadResponse.json();
        if (!uploadResponse.ok() || !uploadResult.success) {
            throw new Error(`Image upload failed: ${uploadResult.error || uploadResponse.status()}`);
        }
        await page.waitForFunction(() => {
            const form = document.querySelector('#product-create-form');
            const input = form && form.querySelector('input[name="primary_image_path"]');
            return input && input.value.trim() !== '';
        });
        await page.waitForFunction(() => {
            const image = document.querySelector('#product-create-form #image_preview');
            return image && image.complete;
        }, null, { timeout: 15000 });
        const previewImage = await productForm.locator('#image_preview').evaluate((image) => ({
            url: image.currentSrc || image.src,
            width: image.naturalWidth
        }));
        if (previewImage.width === 0) {
            throw new Error(
                `The upload endpoint accepted the image, but its preview URL does not load: ${previewImage.url}`
            );
        }

        await productForm.getByRole('button', { name: 'Save Product' }).click();
        await page.waitForURL(
            (url) => url.pathname === '/admin/catalog/products',
            { timeout: 20000 }
        );

        const confirmation = page.getByText('Product created successfully.', { exact: false });
        await confirmation.waitFor({ state: 'visible', timeout: 10000 });
        console.log(`Created draft product "${productName}" successfully.`);
    } finally {
        await browser.close();
    }
}

run().catch((error) => {
    console.error(`Product test failed: ${error.message}`);
    process.exitCode = 1;
});
