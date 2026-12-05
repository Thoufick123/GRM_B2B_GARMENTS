# GRM_B2B_GARMENTS

B2B Garments Marketplace Platform

## Product creation browser test

`tests/playwright_test.js` signs in as an admin, creates the requested category and
subcategory if they do not already exist, uploads one image, and creates a **draft**
product named `testing`. Defaults are category `maternity3` and subcategory `women`;
these can be changed with `PRODUCT_CATEGORY` and `PRODUCT_SUBCATEGORY`. The product,
category, subcategory, and uploaded media are not automatically deleted.

Set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in your environment. The script defaults to
`https://www.grmgarments.com` and uses the only supported image in `images/`. To use
another image, set `PRODUCT_IMAGE` to its full path; to use another image folder, set
`PRODUCT_IMAGE_DIR` (the folder must contain exactly one supported image).
The browser opens visibly in Chrome (or Edge if Chrome is unavailable) so you can watch
the test run.

Run from the project directory:

```powershell
node .\tests\playwright_test.js
```

For the live site, set `BASE_URL` to `https://www.grmgarments.com` and explicitly set
`ALLOW_LIVE_WRITES=1`. This can create a persistent category, subcategory, draft product,
and media upload; only run it when you intend to make those changes.
