# Zrzur Bot for Paymenter

Your shop in your [Zrzur](https://zrzur.com) server. By Bloxent, part of Zrzur.

<!-- cover -->
![Zrzur Bot for Paymenter: your shop in your zrzur server](art/cover.png)
<!-- /cover -->

- **Customers connect themselves** on their account page: with one press, or with a code they type in the chat. The same Zrzur account is never two customers.
- **Roles for customers.** For any service or for single products. They are put on by themselves, and taken off when the service ends. Roles with power over your server cannot be chosen, so nobody can buy one.
- **News for your team** in any channel: orders, paid bills, services on and off, tickets, somebody who wants to leave. With names only where you want them.
- **Tickets answered in the chat.** Customers see their own, your team sees those that wait. Read, press, write: it stands in the ticket as if it was written there.
- **Commands** `/link`, `/services`, `/bills` and `/tickets`. Only the person who asked sees the answer.
- **Messages to customers** about bills, services and answers, only if they switch it on.
- Seven languages, each person in their own.
- No extra program to run.

<!-- pictures -->
## In pictures

### Customers connect themselves

With one press, or with a code in the chat.

![The page to connect a Zrzur account](art/page.webp)

### Roles for customers

Put on by themselves, taken off when the service ends.

![The list of roles](art/roles.webp)

### News for your team

Which channel hears of what.

![The list of channels](art/channels.webp)

### Who is connected

Name in the chat beside the customer.

![The list of connected people](art/people.webp)

### In Arabic and on a phone

<img src="art/arabic.webp" width="66%" alt="The same page in Arabic, from right to left"> <img src="art/phone.webp" width="26%" alt="The same page on a phone">

<!-- /pictures -->

## Put it in

<!-- way -->
The short way is one press on our page [Bloxent](https://github.com/bloxent/paymenter-bloxent), or `blx shop install zrzur` on the command line. By hand:
<!-- /way -->

1. Unpack the file into `extensions/Others/BloxentZrzur`, and turn on **BloxentZrzur** in the admin menu under *Extensions*.
2. Make a bot in Zrzur under *Settings, My Bots*, and invite it to your server. It needs to write messages and give roles, and its own role has to stand above those it gives.
3. Put its token and the ID of your server into the settings of the extension.
4. For commands and buttons: put the address the settings show into the bot, make a secret there and put it into the settings.
5. Open *Zrzur, Connection*. It says what works and what is missing. Press *Put the commands into the server*.

For connecting with one press also put in the client secret, and allow the address the settings show.

Tried with Paymenter 1.6.3. Zrzur has to reach your shop from outside for commands and buttons; roles and news work without that.

## Good to know

- A shop never waits for Zrzur. Messages stand in a list, and are tried again for some hours when it is silent.
- Everybody's roles are looked at once a day, and at once when a service changes.
- Whoever has the right to see and to change tickets in Paymenter can answer all of them in the chat, everybody else only their own. Take the right away, and it ends at once.
- Messages are kept for 30 days.
- For your panel there is a Zrzur Bot too, with servers, console and backups. Both can stand in one Zrzur server, as two bots.

## Test it

`tests/run.sh <container>` runs all checks in a local Paymenter against a pretended Zrzur, and undoes everything. Never on a shop with customers.
