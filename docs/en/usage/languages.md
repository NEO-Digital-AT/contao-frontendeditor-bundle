---
title: Languages
summary: Editing the language versions of a page side by side, keeping them in step, machine translation proposals (Azure Translator, DeepL or an AI model), outdated translations.
audience: users
language: en
updated: 2026-12-17
---

# Languages

**Edition:** Plus. **Needs:** the switch **Edit language versions (Plus)**; for
proposals also **Request translations (Plus)**. The pages of the languages must
be linked (extension changelanguage; see
[Several websites and languages](../websites-and-languages.md)).

## The page side by side

**At the element:** the tab of a selected element shows its language versions.
A translation symbol means: there is a current version in every language (on a
version: this version is current). **Translation outdated**, **not in all
languages** or **not linked** name what is missing; the context menu opens the
translation window.

1. Click **Languages** in the head of the sidebar.
2. Choose the other language at **Compare with**. The sidebar widens and shows
   two columns: on the left the page that is open, on the right the same page
   in the language chosen.

The left column always shows the open page in its order, article by article,
whether it is the main language or a language version. On the right, next to
each element, stands the element of the other language assigned to it, or
**Missing in (language).** The view moves nothing on the page: where an
element stands is still up to you, in the structure.

![The view "Languages": the open page on the left, the language chosen on the right, each pair with its state. 1: Compare with, 2: column heads, 3: Remove link, 4: state.](bilder/languages.png)

1. **Compare with** chooses the language of the right column. If the page has
   more than one language version, choose the next one here; each works the
   same way.
2. The **column heads** name both languages and stay in place while you
   scroll. On a narrow screen the cards stand one below the other, each with
   the code of its language.
3. **Remove link** on the right card separates a pair (see
   [Assign elements](#assign-elements)).
4. The **state** of the pair.

Each pair has a state:

- **current**: the translation matches the main language as it is now,
- **Translation outdated**: the element in the main language changed after the
  translation,
- **missing**: no element of the other language is assigned to the element,
- **not linked**: the element in the right column is assigned to no element of
  the open page. It stands at the end of its article; an article only the
  other language has follows after all others.

Each card names the type of the element and shows what it shows: the text, for
an image the image, for a gallery its images, for a module or form its name. A
card has a fixed height; what does not fit fades out softly. **Show more**
opens the card, **Show less** closes it again. If an image file is missing on
the server, its file name stands in place of the image. The card of the
language version also says how many of its texts are not translated yet.
**Open translation window** opens the window of the element (below).

Elements inside another element (for example the sections of an accordion or
the elements of an element group) follow that element, indented one step per
level, and are compared the same way: with the elements inside its counterpart
in the other language. On the page of a post (a news, an event and posts of
other extensions built the same way), the elements of the post follow the
articles as a group of their own, next to the elements of its post in the
other language (see "Posts" below).

The states (*current*, *outdated*) are always measured against the main
language, and **Translate whole page** always fills in a version from the main
language: a whole page translated from a version would overwrite the texts of
the main language. To translate the other way round or between two versions,
open the translation window of the element and choose the languages there.

### Empty elements

An element that shows nothing (for example a text without content or a gallery
without images) is marked **empty** and has a dashed red border. Mostly it is a
leftover, so **Delete** is right on its card; for other elements it is in the
menu **…**. Deleting asks first and works only where your permissions allow it.

![An empty element in the view "Languages". 1: empty, 2: Delete.](bilder/languages-empty.png)

## Assign elements

An element of the open page and one of the other language belong together when
they are assigned to each other. Only then does the view show their state, and
only then can the editor translate one from the other. The editor assigns most
of them itself (see [Assigned automatically](#assigned-automatically)); every
assignment can be removed and made again.

![An element missing in the other language. 1: Take over element, 2: Assign element.](bilder/languages-missing.png)

1. **Take over element** copies the element into the other language (see
   [Take over](#take-over)).
2. **Assign element** connects it with an element that is there already
   instead. It is on every card **Missing in (language).** and on every element
   in the right column that is **not linked**, and opens the choice. If no
   element fits, **Take over element** is the highlighted action.

![The choice "Assign element in (language)". 1: only free elements of the same type, 2: Assign.](bilder/languages-assign.png)

1. Only elements **of the same type** that are assigned to no element on this
   page yet can be chosen, each with its article, its text and its image. A
   headline can therefore never be assigned to a gallery. If there is no such
   element, the button is not there; the card **Missing in (language).** then
   says that there is no free element of this type.
2. **Assign** connects the two. The pair then stands side by side, but the
   element on the right stays where it was on its page.

**Remove link** on the right card separates a pair. Both elements then stand
on their own and can be assigned again; the editor does not make a removed
assignment again by itself.

An assignment works both ways: open the page of the other language and the
same pair stands there, with the columns swapped. Every language version is
connected through the element of the main language. If an element of the
English page is assigned to a German one (main language) and the same German
one to a French one, the editor also knows the pair English and French,
without you assigning it there again.

If the editor refuses an assignment, it says why (see
[Common problems](#common-problems)): the elements have different types, one
of them is already assigned to another, or, between two language versions,
neither of them is assigned to an element of the main language.

## Translate an element

Right-click an element on the page (or use **…** in the structure, the
context-menu key or a long press) and choose **Open translation window**; in
the form **All fields** of the element, the button **Open translation window**
does the same. This works on the page of the main language and on the page of a
version, for the elements of the page, the elements inside other elements and
the elements of posts alike.

The window shows every text of the element, whatever made the field (Contao,
the website or another extension):

- text fields, text areas and formatted text,
- every row of a list and every cell of a table,
- the entries of the element (for example the cards of a card list), one group
  per entry,
- the texts of its images: title, alternative text and caption from the file
  manager in the language of the version (an image with its own texts in the
  element keeps them in the element),
- code fields: HTML is translated and its tags stay; other code (CSS,
  JavaScript …) is shown and can be changed, but gets no machine proposal.

Not in the window: choices, check boxes, links, dates, CSS ID and classes.

![The translation window of an image with headline, alternate text, image title and caption. 1: the languages translated from and into, with "Swap languages" between them. 2: "Translate all fields". 3: "Translate this field" next to a text.](bilder/translation-window.png)

At the top you choose the direction: **Translate from** and **Translate into**,
any two languages of the page. The language translated from is on the left, the
language translated into on the right. At first the window translates from the
language of the page you are on: on a version into the main language, on the
page of the main language into the version you translated into last (otherwise
the first one).

- **Swap languages** (⇄, between both) turns the direction round. Choosing the
  language translated into under **Translate from** does the same.
- Under **Translate from** only languages that have the element can be chosen.
  If the element is missing in the language translated into, **Take over
  element** copies it there (below).

Every text can be changed directly. With a translation service:

- **Translate all fields** (at the top): proposals for every text you may
  change, in one go,
- **Translate this field** (the button next to a text): a proposal for this
  text only.

Until the proposals are there, a veil with a spinner and **Translating …** lies
over the texts of the window (with **Translate this field** over that text
only), the button shows a spinner, and nothing in the window can be typed or
chosen. The same applies while the window loads (**Loading …**) or saves
(**Saving …**); **Cancel** and the close button stay usable and close the
window without asking.

Proposals are marked "Proposal (service) – please check".

![The translation window after "Translate all fields". 1: a proposal in the field of the language translated into. 2: its mark "Proposal (AI model) – please check". 3: "Save".](bilder/translation-proposals.png)

**Example** (the image above, the window opened on the English page, translating
into the main language German):

| Text | English | Proposal (German) |
| --- | --- | --- |
| Headline | The terrace | Die Terrasse |
| Alternate text | View of the lake from the terrace | Blick auf den See von der Terrasse |
| Image title | Terrace by the lake | Terrasse am See |
| Image caption | The terrace in the evening | Die Terrasse am Abend |

Check each proposal and change it in its field where needed; nothing is saved
before **Save**.

**Save** saves what changed into the language on the right and updates the
states:

- from the main language into a version: the version is **current**,
- from a version into the main language: the main language changed, so its
  other versions are **outdated**; the version translated from is **current**,
- from one version into another: the version translated into gets the state of
  the version translated from (**current** if that one is current, **outdated**
  if it is outdated). The reference stays the element of the main language.

A translation counts as current only once every text was saved. **Cancel**, the
close button or Esc closes the window.

If texts are changed but not saved, choosing other languages or closing the
window asks first: **Save** saves them and goes on, **Discard** drops them,
**Cancel** stays in the window.

A text you may not change is shown greyed out with the reason: no permission
for the field, or the entry does not exist in the version yet (add it to the
element first). If the element is missing in the version, **Take over
element** copies it there.

Image texts belong to the file: they apply wherever the image is shown in that
language. Changing them needs the permission to edit files in the file manager.

## Translate the whole page

In the view **Languages**, **Translate whole page** makes proposals for

- every outdated element: all its texts,
- every element with texts that are not translated yet: only those texts.

Without a translation service the button is shown, but not highlighted. A
click, like **Translate all fields** and **Translate this field** in the
translation window, opens the dialog **No translation service set up** and
translates nothing. Users who may open *Access keys and licences* get **Enter
key**, which opens that page in a new tab (**Open settings**, which opens the
settings of the editor, when only the choice of the service or the model of
the AI connection is missing). Everyone else reads that the administrator has
to set up a service. Once it is set up, a new click works without loading the
page again: the editor asks the server anew.

If there is nothing to translate, a note says so instead: "Nothing to translate:
all elements in (language) are up to date." If elements are missing in the
version, the note says they have to be taken over first (**Take over
element**); elements that exist only in the version are named in the note.
Without the permission to change the elements that are behind, the note says
that the permission is missing. If none of the elements gets a proposal, a note
says so: the texts that still need a translation cannot be translated by
machine (for example CSS or JavaScript code), or you cannot change them here;
**Open translation window** shows the reason at each text.

While it runs, a veil with a spinner lies over the comparison and says how far
it is (**Translating element 2 of 5 …**, also in the bar), the card being
translated is marked, and the cards and buttons are locked until it is done.
The proposals of each element appear in its card.

![The view "Languages" while the whole page is translated. 1: the veil over the comparison, with how far it is. 2: the same in the bar above it.](bilder/translate-page-progress.png)

Nothing is saved yet. Each element shows how many proposals it has:
**Apply and save** saves them as they are, **Check** opens them in the window,
**Discard** drops them. **Apply all proposals** saves all of them. Proposals
that are not saved yet are asked about before another language is chosen, the
view is left or an element is taken over on this page (**Save**, **Discard**,
**Cancel**).

Links and other insert tags stay as they are. Which service translates is
chosen in the settings of the editor (Azure Translator, DeepL or an AI model).

## Outdated translations

When a text of an element in the main language changes (a field, an entry or
the texts of its images in the main language; in the editor or in the back
end), its translations count as outdated. You see it:

- at the element and in the sidebar of the language version (*outdated*),
- in Contao's list of content elements (a symbol),
- in the back-end list **Translations**, with a filter.

For an outdated translation, **Open translation window** is the highlighted
button. If the translation is still right, **…** › **Mark as current** confirms
it.

## Keep the languages in step

On a page that exists in several languages, the editor keeps its elements in
step: a move is carried into the other language versions without asking; for
the other changes of the structure it asks whether they apply there as well.
This belongs to the edition Plus: without a Plus licence for the website,
without linked language versions or without the switch **Edit language
versions (Plus)** it does not ask, and every change applies to its own page
only. For a new element it also asks only when it can translate: with the
switch **Request translations (Plus)** and a translation service set up.
Otherwise the new element stays in its language; it can be taken over later
in the view **Languages**. It asks only where the element has a linked
counterpart there, or, for a new element, where the page has other languages. Versions made before the editor
are paired first (see [Assigned automatically](#assigned-automatically)), so
the question also comes for elements whose tab still says **not linked**.

- **New element** (inserted, or duplicated): when its form is saved and closed,
  choose per language:
  - **Insert at the same place and translate**: a copy goes to the matching
    place (after the counterpart of the element before it, otherwise at the
    top of the matching article or element), is translated by the translation
    service of the settings and linked as current. Elements inside it come
    along and are translated too. If the translation service refuses or does
    not answer, the copy is removed again; the message says why.
  - **Link with an existing element**: for an element that is there already
    and belongs to none yet (an element only that language had); the list
    shows such elements of the matching article, those of the same type first.
  - **Do not insert, only in this language**: the element stays in this
    language only; its tab says **not in all languages**. It can be taken over
    later in the view **Languages**.

  **Only here** closes the question without doing anything in the other
  languages. On the page of a version the main language comes first: the
  element of the main language is translated from the language of the page,
  the other versions as well. Without an element in the main language no
  other version can be linked; the dialog says so.
- **Image replaced** (context menu, the element's menu, or the image tools
  while editing): once saved, the editor asks whether the counterparts get the
  same image, with a box per language. **Only on this page** leaves the other
  languages as they are; the link stays. Alternative text and caption stay
  those of each language.
- **Move** (arrow keys, **Move up**, **Move down**, dragging): the
  counterparts go along without asking, to the matching place (after the
  counterpart of the element before it, otherwise to the top), so that the
  elements stand in the same order in every language. Where that is not
  possible, for example for a missing permission there, the message says so.
- **Hide, show**: the same question before the change; the counterparts get
  the same visibility. **Only here** changes this page only.
- **Delete**: instead of the browser's question, the editor lists the
  languages that have the element, each with a box. Where the box is not
  ticked, the element stays there and is no longer linked with any other
  element (state **not linked**).

A message at the bottom says what was done in the other languages, or why not
(for example a missing permission there). Every change goes through Contao's
permissions and versions as in the back end; deleted elements stay in Contao's
undo list.

![The question after a new element on the page of the main language: for German and French each "Insert at the same place and translate" (chosen), "Link with an existing element" (for German with the element only German has) and "Do not insert, only in this language".](bilder/sync-new-element.png)

![After a new image on the German page: English (main language) and French ticked, "Replace there too" or "Only on this page".](bilder/sync-image.png)

![Deleting on the page of the main language: German ticked, French not; the note says that the French element stays and is no longer linked.](bilder/sync-delete.png)

## Take over

- **Take over element**: an element missing in the other language is copied
  there and assigned, with a translation proposal right away. It goes into the
  matching container of the version: the article, the element it is in (for
  example the accordion), or the post. An element that contains elements takes
  them along; each of them is assigned and still has to be translated. If the
  container itself is missing in the version, the element says so: take over
  the container first.
- **Take over into (main language)**: the other way round, for an element that
  exists only in the version, for example because it was written there first.
  It is copied into the page of the main language, at the matching place of
  the article that belongs to its article (after the counterpart of the
  nearest element before it, otherwise at the top), and assigned; the element
  of the version counts as **current**. The translation window opens right
  away, from the version into the main language (for example "English → German
  (main language)"), with proposals where a translation service is set up.
  **Save** writes the translation into the element of the main language; the
  element of the version stays current. Until then the copy in the main
  language shows the texts of the version. Elements inside another element and
  elements of posts go into the matching element or post of the main
  language, and the elements in the element taken over come along, each
  assigned and current. Where taking over is not possible, the element says
  why instead: the article, the element it is in or the post is missing in the
  main language, or you do not have the permission (see
  [Permissions](../permissions.md)).

**Assign element** (above) connects an existing element without copying
anything.

## Assigned automatically

Which article belongs to which: an article linked with changelanguage belongs
to its article in the main language. The others are paired by what they
contain, column by column: the types of their elements in order, the same
image, gallery, module or form, the same title. An article only one language
has, or another order of the articles, therefore does not shift the others.
Articles left over are paired in order where they have a type of element in
common or one of them is empty (a new language version); an article without a
counterpart stands alone at the end. Articles once paired this way stay
paired, also when their content changes later.

Language versions that existed before the editor: the first time a page is
compared, the editor assigns the elements that belong to none yet, in three
steps, each only between elements of the same type:

1. For each pair of articles, the elements that stand in the same order with
   the same type. An element only one side has does not shift the rest.
2. The same for the elements inside two assigned elements (an accordion and
   its counterpart, for example) and the elements of a post and of its post in
   the version, level by level.
3. What is left after that, across the whole page: two elements that show the
   same thing (the same image, gallery, module or form, the same included
   element or video), when each of the two pages has exactly one such element.
   This way the editor also finds an element that stands in another article in
   the version.

An assignment made this way counts as current; a later change in the main
language marks it outdated. Each step happens once per article, element, post
and page: an assignment you remove is not made again, and elements added later
are taken over or assigned by hand. If an automatic assignment is wrong, remove
it and assign the right element.

## Included elements

Elements that an element of an article includes from another page (see
[Changing the structure](structure.md#included-elements)) appear under that
element, one level deeper and marked **included**. Their counterpart is the
element of the other language on the language version of the page they are
stored on: when a module includes the boxes of a hidden page per language
(German "Bausteine", English "Blocks", the two linked with changelanguage), the
German box stands next to the English one. On the first comparison the editor
assigns the elements of these pages as it does those of the page itself (see
[Assigned automatically](#assigned-automatically)).

![The module "Drei Vorteile" in both languages (frame 1), below it its included elements marked "included" (frame 2) with the counterpart in the other language (frame 3).](bilder/languages-included.png)

- The translation window, the states and **Translate whole page** work as for
  the elements of the page; the translation is made between the pages the
  elements are stored on.
- There is no **Assign element** or **Take over element** here: when the
  counterpart is missing, the button opens the page the element is stored on,
  where it is assigned or taken over.
- A counterpart is shown only if you may open the page it is stored on (your
  page mounts in Contao); otherwise the card says **Missing in (language).**

## Posts

The elements of a news, an event or a post of another extension built the same
way have language versions when the posts of the languages are linked with
changelanguage: the archive of the version names the archive of the main
language, and each post of the version names its post of the main language
(field **Master article** of changelanguage, see
[Several websites and languages](../websites-and-languages.md)). The pages that
show the posts (the reader pages of the archives) are linked like any page.

On such a page, the view **Languages** shows the post after the articles, its
elements next to those of the linked post; the translation window, **Take over
element**, **Take over into (main language)**, the states and **Translate whole
page** work as for the elements of the page. A post that is not linked shows
the note that it does not exist in the other language or is not linked.

## Posts, archives, page settings and records

Besides the elements, the editor translates the texts of whole records: the
title, teaser and meta fields of a post, the settings of a page (title, page
title, description), the title of an archive, the texts of a front-end module
and the records of other back-end modules. The window is the same as for an
element, with the type and title of the record in its head.

| What | Where | Edition |
| --- | --- | --- |
| Page settings (title, page title, description) | View **Languages**: **Page: title and description** | Plus |
| A post (news, event, FAQ) | View **Posts**: menu of the post → **Translate**; on the page of a post: **Translate** in its head | Plus |
| An archive (news archive, calendar, FAQ category) | View **Posts**: **Language versions of this archive** | Plus |
| A front-end module of Contao (navigation, news list …) | Its menu on the page → **Translate** | Plus |
| A front-end module of an extension or of the website | Its menu on the page → **Translate** | Pro |
| A record of a back-end module of an extension or of the website (a catalogue, offers …) | View **Modules**: the module's list → icon **Translate** at the record | Pro |

**Linking.** A record without a version in the other language says so in
the window and offers two ways:

- **Link an existing entry in (language)**, then **Link**: the list offers the
  records of that language; the one at the same place in its list is marked
  **(suggested)**.
  Posts are linked with changelanguage's field **Master article**, archives
  with its field **Master archive**; records Contao does not link (front-end
  modules, records of extensions) are linked by the editor. Linking two
  archives also links their posts by their order, when both have as many
  posts and none of the version is linked yet.
- **Create as a copy in (language)**: a copy made by Contao, linked at once. A
  post goes into the linked archive of that language, not published, with the
  same dates and author; its address is made from the translated title when
  you save the translation. A post needs its archive linked first (**Link
  archive** in the window).

Opened on a record of a version that has no record in the main language yet
(written on the English page first, for example), the window translates from
that language into the main language: it offers the records of the main
language that have no version yet, and the one you choose becomes the main
record; **Create as a copy** makes the record of the main language. The record
of the main language always stays the main record.

The language of a record comes from its page (a page; a post from the reader
page of its archive), from the pages whose elements show it (an archive), from
its own field **Language**, or from its link.

**New posts in all languages.** When you write a new post in **Posts** and save
it for the first time, the editor creates its versions in every language whose
archive is linked with the post's archive: copies, not published, linked; a
message names them. A post written first in a version (for example on the
English page) gets its record in the main language as well. Translate them
with **Translate** and publish them when they are ready.

**Modules of the website (Pro).** With Pro, the view **Modules** also lists the
back-end modules of the website and of other extensions (not Contao's own).
Their lists get the icon **Translate** before **Edit** at every record that can
be translated on its own.

## Common problems

| What you see | Why | What to do |
| --- | --- | --- |
| No question about the other languages after a new element, an image or deleting | The page has no linked language versions, the licence is not Plus, or you lack the switch **Edit language versions (Plus)** | Link the pages (administrator); see [Permissions](../permissions.md). |
| "… not possible (no permission)" after a question about the other languages | You may not change, move or delete the element in that language, or create one there | Ask your administrator; see [Permissions](../permissions.md). |
| No **Languages** button | The page has no linked language versions, or you lack the switch | Link the pages (administrator); see [Permissions](../permissions.md). |
| Dialog **No translation service set up** | No service has its key on *Access keys and licences*, or the chosen one lacks its key or (AI connection) its model | **Enter key** or **Open settings** in the dialog; without that button ask your administrator. Then click again, no reload needed. |
| "… refused the translation" (with the name of the service) | Key, region or model wrong, or the characters of the plan used up | Administrator: **Test connection** in the section of the service. |
| An included element is shown as **missing** | The page it is stored on has no linked language version, or the element is missing there | Link the pages with changelanguage (administrator), then assign or take it over on the element's page. |
| Elements show as **missing** although they exist in the other language | The elements stand in another order, have other types or do not show the same thing, so they were not assigned automatically | Assign them with **Assign element**; an element of the other language without counterpart stands at the end of its article. |
| Two elements stand side by side as a pair that do not belong together | The editor assigned them by order and type | **Remove link** on the right card, then choose the right element with **Assign element**. |
| **Assign element** is missing on a card | The other language has no free element of the same type on this page, or you may not change the element of the language version | Remove a wrong assignment or take the element over; otherwise ask your administrator. |
| "Only elements of the same type can be assigned to each other." | The two elements have different types | Choose an element of the same type, or take the element over. |
| "One of the elements is already assigned to another element …" | The element already belongs to another pair | Remove that link first, then assign again. |
| "Neither element is assigned to an element of the main language …" | The editor connects two language versions through the element of the main language | First assign or take over one of the two on the page of the main language. |
| Two articles stand side by side that do not belong together | They contain too little to tell them apart (for example only one text each) | Link the articles with changelanguage in the back end; the editor then follows that link. |
| A language version is not offered | You have no access to that language's pages | Ask your administrator. |
| A text in the translation window is greyed out | You may not change that field, or the entry exists only in the main language | Ask your administrator for the field; add the entry to the element in the version. |
| Image texts are greyed out | You may not edit files in the file manager, or the file lies outside your file mounts | Ask your administrator. |
| "This element has no counterpart in the main language" | The element of the version is not linked | Assign it with **Assign element** in the view **Languages**, or take it over with **Take over into (main language)**. |
| "The article is missing in (main language)." at an element of the version | Its article belongs to no article of the page in the main language | Create the article on the page of the main language (or link the articles with changelanguage), then take the element over. |
| "The element it is in is missing in (language)." | The element is inside an element (an accordion, an element group …) that has no counterpart in that language | Take over or assign that element first. |
| "The post does not exist in (language), or it is not linked …" | The post has no post in that language, or the posts are not linked with changelanguage | Create the post in that language and set its **Master article** (archive and post, see [Several websites and languages](../websites-and-languages.md)). |
| "You do not have permission to take this element over into (main language)." | The switch **Create, move and delete elements**, or Contao's permission to create the element in the article of the main language, is missing | Ask your administrator; see [Permissions](../permissions.md). |
| "The archive of this post has no language version in (language) yet …" | The archive of the post has no linked archive in that language | **Link archive** and link the archives (or set **Master archive** in the archive of the version). |
| A module of the website is not in the view **Modules** | It needs Pro, or your user group may not open the module | Enter a Pro licence; ask your administrator for the module (**Back end modules**). |
| "Entries of extensions and of your own modules are translated with Pro." | The record belongs to an extension or to the website | Enter a Pro licence. |
