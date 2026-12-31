# Answers for Paymenter

Customers ask in their own words and get the answer from your own pages. And you see what nobody could answer. By Bloxent, part of Zrzur.

<!-- cover -->
![Answers for Paymenter: ask in your own words, get your own pages](art/cover.png)
<!-- /cover -->

- **It reads what you have.** Help pages, posts and pages of our Pages extension, your products with their prices, and answers you write yourself. Change a page, and the answers change with it.
- **Only what this person may see.** Drafts, hidden products and pages for customers stay out of the answers for others.
- **It works on its own.** Without any service it shows the fitting places from your pages, also when a word is misspelt. Nothing leaves your shop.
- **Or somebody writes it.** Choose Claude with your own key, any service that speaks the OpenAI format, or Ollama on a machine of yours. It answers only from your pages and names the page each statement is from. An answer that names none is not shown.
- **Before a ticket is sent**, fitting places appear while the customer types the subject.
- **For your team**, above every ticket: *What do our pages say?* One press puts a draft or a link into the answer. Somebody always reads it before it goes out.
- **What is missing.** Questions nobody could answer stand in a list. Write the answer there, or begin a help page with it.
- Seven languages, light and dark, phone and desktop, in the design of your shop.

<!-- pictures -->
## In pictures

### Ask in your own words

The answer comes from your own pages, with the place it was found. A word may be misspelt.

![The page Ask with a question about a map and the fitting places](art/page.webp)

### See what nobody could answer

Every question without an answer stands in this list. Write the answer there, or begin a help page with it.

![The list of questions nobody could answer in the admin area](art/missing.webp)

### Write answers yourself

Short answers for what people ask again and again. Each can be for everybody or for customers only.

![The list of own answers](art/own.webp)

### Help before the ticket is sent

Fitting places appear while the subject is typed.

![A new ticket with fitting help pages below its subject](art/ticket.webp)

### In Arabic and on a phone

<img src="art/arabic.webp" width="66%" alt="The same page in Arabic, from right to left"> <img src="art/phone.webp" width="26%" alt="The same page on a phone">

<!-- /pictures -->

## Put it in

<!-- way -->
The short way is one press on our page [Bloxent](https://github.com/bloxent/paymenter-bloxent), or `blx shop install answers` on the command line. By hand:
<!-- /way -->

1. Unpack the file into `extensions/Others/BloxentAnswers`, and turn on **BloxentAnswers** in the admin menu under *Extensions*.
2. That is all. The page is at `/ask` and in the menu.
3. If a service should write the answers, choose it in the settings, with its model and key.

Tried with Paymenter 1.6.3.

## What a service gets to read

The question, and places from your pages. Never names, orders or bills. E-mail addresses, passwords, keys, account numbers, IP addresses and phone numbers in a question are covered first, as well as a program can tell them. When a service is on, the page says so to your customers.

You set how many tokens a day may be used and how much one person may ask. When the limit is reached or the service is silent, the places from the pages are shown instead.

## Good to know

- Without a service a question finds pages in its own language, and in English. With a service and a smaller shop, a question in Arabic also finds an English page.
- Questions are kept for 90 days, or as long as you set.
- Another extension can add what it knows: listen to `bxanswers.places` and give back a list of `title`, `text` and `url`.

## Test it

`tests/run.sh <container>` runs all checks in a local Paymenter and undoes everything. Never on a shop with customers.
