# Browser tests

Tests that drive the real editor in a browser, against a running Contao
installation with this extension. They are not part of the PHPUnit suite and
not run by CI: they need a test installation with language versions.

## languages.e2e.cjs

Checks the loading screen and the view **Languages** of one page against each
of its other language versions, and clicks through what an editor does there:

- the loading screen is in the HTML of the view, its bar only moves forward,
  ends at 100 and is gone once the page can be edited;
- the left column holds every element of the open page, in the order of the
  page, whatever its language; the right column the element assigned to it or
  "missing";
- assigned elements always have the same type, no element appears twice;
- pictures of image and gallery cards load, a long card opens with **Show
  more** and closes with **Show less**;
- empty elements are marked "empty" and have **Delete**;
- the server refuses to link elements of different types (`409`,
  `NFE409-type`);
- for some assigned pairs: **Remove link** (both elements then stand on their
  own, also after the view is loaded again), **Assign element** (offers
  exactly the free elements of the same type), choose the element, **Assign**
  (the pair stands side by side again);
- an assignment across articles: an element of a later article linked to an
  element of the same type in an earlier article of the other language stands
  next to it after loading again (needs a page with two articles; links put
  back afterwards);
- included elements (shown by an element of an article through
  `{{insert_content::…}}`, stored on another page): listed in the structure
  after the element that includes them, selectable on the page, duplicating
  refused with the page they are stored on; in the view **Languages** under
  that element, marked "included", with the counterpart from the version of
  their own page (paired by the view); the translation window opens with
  their own pages and is refused with the pages compared. Elements the layout
  includes (header, footer, a popup) are not among them.

Pairs the test did not assign again are restored through the API at the end,
so the links of the installation are as before. Only the element named in
`NFE_EMPTY_ELEMENT` is deleted on purpose.

```bash
NFE_ADMIN_PASSWORD=… node tests/e2e/languages.e2e.cjs /tmp/nfe-shots
```

The argument is optional: a folder for screenshots of each step. The script
prints one line per check (`PASS` / `FAIL`) and exits with 1 when one failed.

| Variable | Default | Meaning |
| --- | --- | --- |
| `NFE_BASE` | `http://127.0.0.1:8000` | Address of the test installation |
| `NFE_PATH` | `de/angebot` | Page to open, with its URL suffix if the installation has one (e.g. `en/rooms.html`) |
| `NFE_ADMIN_USER`, `NFE_ADMIN_PASSWORD` | `admin`, – | Back-end user with the switches of the extension |
| `NFE_PAIRS` | `2` | How many assigned pairs to remove and assign again per comparison |
| `NFE_EMPTY_ELEMENT` | – | ID of an element without content that the test may delete in the view |
| `NFE_INCLUDED` | `0` | How many included elements the page must show at least (sample `de/angebot`: 3, after `sample-included.sql`) |
| `NFE_PLAYWRIGHT` | `playwright` | Name or path of the Playwright package |

The installation needs language versions linked with changelanguage, a
development host or a licence for Plus, and Node.js with Playwright and its
Chromium. The sample installation of `tools/docs-images/` works; so does a copy
of a real website. Run it against several pages: the start page, a page with
galleries and modules, a page whose language versions differ.
