# Browser Tests

The browser tests open your local copy of the website in Firefox, WebKit or Chromium. They use it like a visitor would, and tell you when something no longer works.

## Requirements

Before you run the tests for the first time, you need a few things:

* A working local copy of the website with a MySQL database. If you don't have one yet, follow the **[Installation guide](../../INSTALLATION.md)**.
* A catalog to test with. Your database needs at least 200 anime, including the ones in the `guestTitles` list of `support/library.js`. One Piece and a few shorter anime also need their seasons and episodes.
* An account in your local database. Add its profile name to your `.env` file. It's the last part of the address of your profile, like `your-name` in `/profile/your-name`.
  ```dotenv
  BROWSER_TEST_USER=your-name
  ```
* The browsers:
  ```bash
  npx playwright-core install firefox webkit chromium-headless-shell
  ```

You don't have to add anything to your library. The tests sign in with your account, but use a library they fill with titles from your catalog.

## Running the Tests

Run all tests in Firefox:

```bash
npm run test:browser
```

You can also choose the tests, the browser and the width of the window:

```bash
npm run test:browser -- library-search search-bar       # two tests
npm run test:browser -- library-search:webkit           # one test in WebKit
npm run test:browser -- search-bar:chromium:800         # one test in Chromium, 800 pixels wide
npm run test:browser -- --engine=webkit                 # all tests in WebKit
```

You see `ok` or `FAIL` for every test. If a test fails, you also see what went wrong. You can find screenshots in `.build/browser-tests/screenshots`.

## Your Database

The tests leave your database as it is. The library they use only exists in temporary tables, and your own library isn't touched. Most tests can only read your other tables. The few that save something take it back right away.

To be safe, the tests only run when `APP_ENV` is set to `local`.

## Writing a Test

Each file in the `checks` folder is a test, named after the part of the website it covers. If one of them fits your change, add to it. Otherwise, create a new file, and it runs along with the others.

Here is a small test that opens your library and looks at the titles you plan to watch:

```js
import { runLibraryCheck, Status } from '../support/library.js'

await runLibraryCheck({}, async ({ openLibrary, show, rows, verify }) => {
    await openLibrary()
    await show(Status.Planning)
    verify('Planning shows its titles', (await rows()).length > 0)
})
```

Keep these in mind when you write yours:

* Your catalog isn't the same as someone else's. Compare the page before and after a step instead of expecting certain titles.
* Use `collectChanges` from `support/library.js` to see what a page sends to the server, and to answer it yourself.
* Use `runCheck` from `support/check.js` for pages outside the library.
* Add `saves: true` if your test has to save something on the server.
* MySQL can only read a temporary table once per query. Pages that read your library twice, like In Common and the search suggestions, don't work in a test that's signed in. Use `isGuest: true` if the page also works signed out.
