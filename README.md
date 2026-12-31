<p align="center">
  <picture>
    <source media="(prefers-reduced-motion: reduce) and (prefers-color-scheme: dark)" srcset=".github/assets/loop-dark-still.webp">
    <source media="(prefers-reduced-motion: reduce)" srcset=".github/assets/loop-light-still.webp">
    <source media="(prefers-color-scheme: dark)" srcset=".github/assets/loop-dark.webp">
    <img src=".github/assets/loop-light.webp" alt="Looping 3D animation: a paper plane flies around the shop and message bubbles pop up" width="480">
  </picture>
</p>

<h1 align="center">Telegram Alerts for f-commerce</h1>

<p align="center">New orders, low stock, messages and more in a Telegram chat, for you or for your team.</p>

<p align="center">
  <a href="https://github.com/fossasoft/f-commerce-telegram/releases/latest"><img src="https://img.shields.io/github/v/release/fossasoft/f-commerce-telegram?style=flat-square&label=release&color=171717&labelColor=52525b" alt="Latest release"></a>
  <a href="https://f-commerce.io"><img src="https://img.shields.io/badge/f--commerce-2.8.0%20or%20newer-171717?style=flat-square&labelColor=52525b" alt="f-commerce: 2.8.0 or newer"></a>
  <a href="LICENSE.md"><img src="https://img.shields.io/badge/licence-GPL--3.0-171717?style=flat-square&labelColor=52525b" alt="licence: GPL-3.0"></a>
</p>

<p align="center">
  <a href="https://f-commerce.io">f-commerce.io</a> ·
  <a href="https://docs.f-commerce.io/extensions">Documentation</a> ·
  <a href="https://github.com/fossasoft/f-commerce-telegram/releases/latest">Download</a> ·
  <a href="https://github.com/fossasoft/f-commerce-telegram/issues">Report a problem</a> ·
  <a href="https://fossasoft.com">Fossasoft</a>
</p>

```sh
php fc package github https://github.com/fossasoft/f-commerce-telegram
php fc extension install other telegram
```

## What it does

| | |
|---|---|
| **Orders** | New ones with products, total, payment and shipping, and orders that failed first and get paid later |
| **Stock** | Products that an order sells out, or brings to the number you choose |
| **People** | Contact messages, return requests, new customers and new reviews |
| **Your team** | Several chats, groups or channels |
| **Private** | Customer details stay out of the messages unless you turn them on |
| **Languages** | English and Greek |

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".github/assets/settings-dark.webp">
    <img src=".github/assets/settings-light.webp" alt="The settings page of Telegram Alerts in the f-commerce admin" width="760">
  </picture>
</p>

## How it works

1. Something happens in the shop, for example a new order.
2. The customer gets their page first, so a slow Telegram never slows the shop.
3. Your bot writes to the chats you chose.

## What you need

- f-commerce 2.8.0 or newer
- A Telegram account. The bot is free and takes a minute to make.

## Install

**In the admin**

1. Open **Extensions > Installer > Add from GitHub** and paste:

   ```text
   https://github.com/fossasoft/f-commerce-telegram
   ```

2. Open **Extensions > Extensions > Other**, press **Install** beside Telegram Alerts and then **Edit**.

**Over SSH**, in the shop's folder, run the commands at the top of this page.

**From a file:** download `telegram.fcmod.zip` from the [latest release](https://github.com/fossasoft/f-commerce-telegram/releases/latest) and upload it in **Extensions > Installer**. Keep the file name: it is the extension's code.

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

## Update

**Extensions > Installer > Check** looks for a new release here, then press **Update**. Your settings stay. To update by itself, turn on **Automatic updates** for the package and schedule this from the shop's folder:

```sh
php fc package auto-update
```

## Remove

Uninstall it in Extensions > Other, then in Extensions > Installer. Delete the bot with @BotFather if you do not need it.

## For developers

`./build.sh` writes `dist/telegram.fcmod.zip` and its checksum. Raise the version in `package/install.json` for each release.

How extensions are made: [docs.f-commerce.io/extensions](https://docs.f-commerce.io/extensions).

## More for your shop

| | |
|---|---|
| Payments | [Piraeus Bank](https://github.com/fossasoft/f-commerce-piraeus-bank) · [myPOS](https://github.com/fossasoft/f-commerce-mypos) |
| Couriers | [ACS Courier](https://github.com/fossasoft/f-commerce-acs-courier) · [ELTA Courier](https://github.com/fossasoft/f-commerce-elta-courier) |
| Marketplaces and feeds | [Skroutz](https://github.com/fossasoft/f-commerce-skroutz) · [BestPrice](https://github.com/fossasoft/f-commerce-bestprice) · [Product Feeds](https://github.com/fossasoft/f-commerce-product-feeds) |
| Analytics and ads | [Google Analytics and Ads](https://github.com/fossasoft/f-commerce-google) · [Meta Pixel](https://github.com/fossasoft/f-commerce-meta) · [TikTok Pixel](https://github.com/fossasoft/f-commerce-tiktok) |
| Search | [Smart Search](https://github.com/fossasoft/f-commerce-smart-search) |
| Languages | [Greek language pack](https://github.com/fossasoft/f-commerce-greek) |

The extensions that come with the shop are in the [catalog](https://f-commerce.io/marketplace).

## Licence

[GNU GPL version 3](LICENSE.md). This extension is made by Fossasoft. Telegram did not make it and does not support it.

---

<p align="center">
  Made by <a href="https://fossasoft.com">Fossasoft</a> for <a href="https://f-commerce.io">f-commerce</a>, the free, open source shop you host yourself.<br>
  <a href="https://github.com/fossasoft/f-commerce">Source code</a> · <a href="https://docs.f-commerce.io">Documentation</a> · <a href="https://demo.f-commerce.io">Live demo</a> · <a href="https://discord.gg/4hR8AMYH6">Discord</a>
</p>
