# Pradeep Admin

Cross-platform native app source for Android and iOS. It is a separate project from the public website and uses the existing Pradeep PHP database through `../api/admin-mobile.php`.

## Included modules

- Dashboard
- Authors and writers
- Blogs
- Categories
- Donations and donation settings
- Gallery bank
- Newspaper cuttings
- Green Gang stickers
- Volunteers

The app accepts active `admin` and `super_admin` accounts only. Login tokens are stored with Expo SecureStore and expire after 30 days. The PHP API stores only a SHA-256 digest of each token.

## Configure and run

1. Copy `.env.example` to `.env` and set `EXPO_PUBLIC_ADMIN_API_URL` to the HTTPS URL where the PHP API is deployed.
2. From this folder, run `npm start`, then open the project on an Android or iOS device or simulator.
3. To run a local native build, use `npm run android` or `npm run ios` in an environment with the relevant native build tools.

The first API request creates the `admin_mobile_tokens` table in the configured MySQL database. The database account must be allowed to create that table. Existing blog, user, donation, volunteer, gallery, newspaper and sticker data is reused.

The blog editor includes an HTML rich text editor for article content, with formatting, headings, lists and links. It can pick a featured image and an optional custom social image from the device; when no custom social image is set, the featured image is used. Gallery Bank, Newspaper Cuttings and Green Gang stickers support multi-image uploads from the device.

## API overview

`POST api/admin-mobile.php` with `action: login` returns a short-lived bearer token. Authenticated module reads use `?module=<module>`. Authenticated writes use a JSON `action` such as `save_blog`, `save_category`, `update_donation_status`, or `save_sticker`. Non-admin roles are rejected by the API even if they know the endpoint.
