# Telegram Alerts for f-commerce

New orders, low stock, messages and more in a Telegram chat, for you or for your team.

- New orders with products, total, payment and shipping, and orders that failed first and get paid later
- Products that an order sells out, or brings to the number you choose
- Contact messages, return requests, new customers and new reviews
- Several chats, groups or channels
- Customer details stay out of the messages unless you turn them on
- English and Greek

Needs f-commerce 2.8.0 or newer.

## Install

In the admin, open **Extensions > Installer > Add from GitHub** and paste `https://github.com/fossasoft/f-commerce-telegram`. Then open **Extensions > Extensions > Other**, press **Install** beside Telegram Alerts and then **Edit**.

Or over SSH, in the shop's folder:

```sh
php fc package github https://github.com/fossasoft/f-commerce-telegram
php fc extension install other telegram
```

## Set up

1. In Telegram, write to [@BotFather](https://t.me/BotFather), send `/newbot` and follow the steps. Paste the token it gives you.
2. Write anything to your new bot. For a team, add the bot to a group and write `/start` there.
3. Press **Find chats** and choose yours. Press **Send a test**.
4. Choose the alerts, turn it on and save.

## Good to know

- **Names and contact details** is off at first. When it is on, the customer's name, telephone, email, address and message go to Telegram. Say so in your privacy policy.
- Messages are in the language of your admin, English or Greek.
- Messages go out after the customer has their page, so a slow Telegram does not slow the shop.
- A message that Telegram refuses is not sent again. The reason is in System > Maintenance > Error Logs.

## Build

`./build.sh` writes `dist/telegram.fcmod.zip` and its checksum. Raise the version in `package/install.json` for each release.

This extension is made by Fossasoft. Telegram did not make it and does not support it.
