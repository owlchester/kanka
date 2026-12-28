# 🎨 Compiling assets

During development, when changes to vue, js or css code are made its necessary to run `sail yarn dev` to re-compile your assets in the background and reload the page whenever something changes in the css, vue or js code.

Once you're ready for prod, stop `dev` mode and run `sail yarn build`, this takes around 5-10 seconds, builds all compiled assets and deletes old asset files that are replaced, commit those changes to git.

## Deploying assets to r2

To deploy assets to prod, set the `ASSET_URL` env to the cloudflare R2 asset URL.

Now rebuild the assets

> sail yarn build

Next, sync the build folder to s3.

> aws s3 sync public/build/ s3://$R2_BUCKET/build/ --include "*" --acl public-read --delete --profile kanka-r2-app --endpoint-url "$R2_ENDPOINT"

If doing an update, first do sync without --delete.
 
For the api docs to work, the same needs to be done for the `public/vendor/binarytorch` folder.

> aws s3 sync public/vendor/binarytorch/ s3://$R2_BUCKET/vendor/binarytorch/ --include "*" --acl public-read --delete --profile kanka-r2-app --endpoint-url "$R2_ENDPOINT"

For summernote etc, the same needs to be done for the `public/js/` folder.

> aws s3 sync public/vendor/summernote/ "s3://$R2_BUCKET/vendor/summernote/" --include "*" --acl public-read --delete  --profile kanka-r2-app --endpoint-url "$R2_ENDPOINT""

## Images

Stuff like default thumbnails

> aws s3 sync public/images/ s3://kanka-user-assets/images/ --include "*" --acl public-read --delete
