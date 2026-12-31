# Bridge

Your shop and your panel as one. People buy in [Paymenter](https://paymenter.org), their server is made here, and one sign-in opens both.

Made by [Zrzur](https://zrzur.com), part of [Bloxent](https://github.com/bloxent): extensions and a new look for Pterodactyl v2 and for Paymenter.

This is the half for the panel. The other half is [Bridge for Paymenter](https://github.com/bloxent/paymenter-bridge). You need both.

## What you get

- **In the panel:** until when a server is paid, what it costs, and a button that leads to the open bill. A server that is not paid says so.
- **In the shop:** the server on the page of its service, with address, load, start, stop, restart and the console, and its files, databases, backups, schedules, helpers and start values.
- **One sign-in.** From the shop into the panel and back, without a password in between.
- **One page for you.** Which shop is connected, when it was last heard, and which servers belong to it.
- **Seven languages:** English, Arabic (right to left), German, French, Spanish, Russian and Chinese.

## Every feature in pictures

### A server says until when it is paid

On top of the console, with the price and the way to the bill.

![The console of a server with the line of the shop above it: paid until a date, the price and a button](art/page.webp)

### Everything about the shop on one page

A code to connect it, when it was last heard, and what it may do.

![The page Bridge in the admin area with the connected shop](art/admin.webp)

### In Arabic and on a phone

<img src="art/arabic.webp" width="66%" alt="The same page in Arabic, from right to left"> <img src="art/phone.webp" width="26%" alt="The same page on a phone">

## Install

You need Pterodactyl v2 and a shop with Paymenter 1.6 or newer.

Both halves in one step, on the machine shop and panel are on, with our tool [blx](https://github.com/bloxent/bloxent):

    blx shop kit host

Only this half:

    blx install bridge

Or in the panel: take the `.pteroext` file from the newest release, open Admin, Extensions, press Install, choose it and tick "Enable after install". Then:

1. Admin area, **Bridge**, make a code.
2. In the shop: Servers, new, **Bridge**, paste the code, press the button that tests the connection.

With our theme [Roost](https://github.com/bloxent/roost) on both sides, the shop also wears the design of the panel.

`blx remove bridge` takes it out. The servers stay as they are; the shop can no longer reach them.

## How it stays safe

- The code can make and delete servers. Give it to nobody. A new code ends the old one at once.
- Every message is signed, carries its time and counts once.
- **The same e-mail address proves nothing.** Somebody who already has an account here connects it themselves, signed in on both sides.
- Administrators and accounts with a second factor are never signed in by a link.
- What the shop does with files, databases, backups, schedules, helpers and start values, the panel does itself, with the rights, limits and records of the owner of the server. Only a fixed list of questions is possible, and only for servers bought in the shop.
- A link that signs somebody in works once and only for seconds.
- When the shop is silent, nothing is paused and nothing is deleted.

Money is decided in the shop, servers in the panel. Neither writes into the database of the other.

## Limits

- A panel listens to one shop. Another one takes its place with a new code.
- One service is one server. Another size changes memory, disk and processor, not the game.
- Before a server is deleted there are days to stop it, but no last backup is made by itself.
- Tried with Paymenter 1.6.3 and Pterodactyl v2 in Docker. Not tried: real payments through this way, and a panel with several machines far apart.

## Outside calls

Only to your shop, at the address you connected.
