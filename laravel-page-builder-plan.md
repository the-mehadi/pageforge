# Laravel Page Builder Package: পরিকল্পনা (শুরু থেকে শেষ)

## ১. গোল

যেকোনো Laravel project-এ install করা যায় এমন, Elementor-এর মতো একটা visual page builder। Admin code না লিখে পেজ বানাবে, আর developer নিজের widget যোগ করতে পারবে।

**সফল হয়েছে ধরবেন যখন:**
- নতুন Laravel app-এ অল্প কয়েকটা command-এ চালু হয়
- User-এর Node বা React জানা লাগে না
- Host app-এর design বা route ভাঙে না
- নতুন version-এ পুরনো পেজ ঠিক থাকে

**প্রথম version-এ যা থাকবে না:** theme builder, popup builder, e-commerce, form builder।

## ২. কী কী লাগবে

| বিষয় | প্রয়োজন |
|---|---|
| Backend | PHP, Composer, Laravel |
| Editor | React, Puck (`@puckeditor/core`), Vite |
| Build tool | Node 20 বা তার পরের (শুধু আপনার) |
| Database | MySQL, PostgreSQL বা SQLite |
| Testing | Pest, Orchestra Testbench, browser test |
| অন্যান্য | Git, GitHub, Packagist account |

কোন কোন Laravel ও PHP version support করবেন, তা শুরুতেই ঠিক করে CI-তে পরীক্ষা করবেন।

## ৩. Architecture

| অংশ | দায়িত্ব |
|---|---|
| Editor (React + Puck) | drag-drop করে JSON বানানো |
| Core (Laravel) | save, draft/publish, revision, media, permission |
| Widget system | setting, editor preview, public view |
| Renderer (Blade) | JSON থেকে HTML ও CSS |

**Flow:** Edit → Draft save → Publish → Validate → HTML/CSS তৈরি ও cache → Visitor দেখবে

**Data:** pages, revisions, templates, media। প্রতিটি JSON-এ schema version থাকবে। Dynamic widget থাকলে সেই অংশ cache-এর বাইরে রাখতে হবে।

**Custom widget:** developer শুধু PHP class ও Blade view লিখবে। Editor সেখান থেকে setting নেবে এবং server থেকে preview আনবে।

## ৪. Development ধাপ

সময় আপনার অভিজ্ঞতা ও দৈনিক কাজের ঘণ্টার উপর নির্ভর করবে, তাই এখানে ধাপ অনুযায়ী ভাগ করা হলো।

- [ ] **ধাপ ০, গবেষণা:** existing package ব্যবহার করে সমস্যাগুলো লিখুন
- [ ] **ধাপ ১, Skeleton:** package structure, service provider, config, migration, test setup
- [ ] **ধাপ ২, Core:** page CRUD, permission, route
- [ ] **ধাপ ৩, Editor:** Puck যোগ, save ও load, asset build
- [ ] **ধাপ ৪, Widget ও Renderer:** Container, Heading, Text, Image, Button, Video, Spacer
- [ ] **ধাপ ৫, Publish:** draft/publish, cache, revision
- [ ] **ধাপ ৬, Design:** responsive control, spacing, color, typography, global style
- [ ] **ধাপ ৭, Productivity:** media library, template, import/export
- [ ] **ধাপ ৮, Extension:** custom PHP widget API ও server preview
- [ ] **ধাপ ৯, Release:** documentation, CI, Packagist

প্রতিটি ধাপ শেষে একটা নতুন Laravel app-এ install করে যাচাই করবেন।

## ৫. Install process (লক্ষ্য)

> Package এখনো তৈরি হয়নি। নিচের নাম ও command আপনাকে বানাতে হবে।

### Development-এর সময়
1. একটা test Laravel app বানান।
2. `packages/yourname/page-builder` folder-এ package রাখুন।
3. App থেকে local path repository হিসেবে যুক্ত করুন:

```bash
composer config repositories.page-builder path packages/yourname/page-builder
composer require yourname/page-builder:@dev
```

### Release-এর পরে user যা করবে

```bash
composer require yourname/page-builder
php artisan pagebuilder:install
php artisan migrate
php artisan storage:link
```

`pagebuilder:install` command config আর build করা editor asset publish করবে।

তারপর user:
1. কে edit ও publish করতে পারবে, সেই permission ঠিক করবে
2. Config-এ URL prefix, layout আর media disk দেবে
3. Editor খুলে পেজ বানিয়ে publish করবে

### Upgrade
Package update, নতুন migration চালানো, তারপর asset আবার publish করা।

## ৬. Security checklist

- [ ] Default-এ editor বন্ধ, অনুমতি ছাড়া ঢোকা যাবে না
- [ ] Save ও publish-এ JSON validation
- [ ] Rich text sanitize, `javascript:` link আটকানো
- [ ] Upload-এর file type ও size যাচাই
- [ ] CSRF protection
- [ ] Custom HTML/code widget শুধু বিশ্বস্ত role-এর জন্য

## ৭. Release-এর আগে

- [ ] README ও install guide
- [ ] Widget বানানোর guide
- [ ] License ঠিক করা, ব্যবহৃত library-র license যাচাই
- [ ] Changelog ও version tag
- [ ] একদম নতুন app-এ install ও upgrade পরীক্ষা

## ৮. Widget guideline

### Widget কী
পেজে drag করে বসানোর মতো একটা আলাদা block, যার নিজের setting আছে।

### প্রতিটি widget-এ যা থাকবে

| অংশ | বিবরণ |
|---|---|
| Type নাম | অনন্য, পরে বদলানো যাবে না (যেমন `Heading`) |
| Label, icon, category | Editor-এর widget তালিকার জন্য |
| Content setting | text, image, link ইত্যাদি |
| Style setting | color, spacing, typography, responsive মান |
| Default মান | বসানোর সাথে সাথে যেন ঠিকঠাক দেখায় |
| Validation | কোন মান গ্রহণযোগ্য |
| Editor preview | Editor-এ কেমন দেখাবে |
| Public view | Visitor কী দেখবে (Blade) |
| Asset | দরকার হলে নিজের CSS/JS |

Built-in widget-এর preview React-এ আর public view Blade-এ হবে, দুটো একই রকম দেখাতে হবে। Custom widget-এর preview server থেকে আসবে।

### নিয়ম
- একটা widget একটাই কাজ করবে
- যত কম wrapper element পারা যায়
- CSS class-এ package-এর prefix (যেমন `pb-`), কোনো global style নয়
- Output escape, rich text sanitize, link যাচাই
- Asset শুধু সেই পেজে load হবে যেখানে widget আছে
- Core code না বদলে register করা যাবে
- Data না থাকলে বা ভুল হলে পেজ ভাঙবে না
- নতুন setting-এ default থাকবে; পুরনো setting-এর নাম বদলালে migration লাগবে
- অচেনা বা মুছে ফেলা widget-এর data রেখে দিতে হবে, public page-এ দেখাবে না

### Widget-এর তালিকা

| Widget | মূল setting | ধাপ |
|---|---|---|
| Container | direction, gap, width, background | প্রথম |
| Heading | text, tag, alignment | প্রথম |
| Text | rich text | প্রথম |
| Image | file, alt, size, link | প্রথম |
| Button | text, link, style | প্রথম |
| Video | URL, ratio | প্রথম |
| Spacer | height | প্রথম |
| Gallery, Accordion, Tabs | item তালিকা | পরে |
| Form, Posts, Product List | data source | আরও পরে |

### "Widget তৈরি শেষ" কখন বলবেন
- [ ] Editor ও public page-এ একই রকম দেখায়
- [ ] Desktop, tablet, mobile-এ ঠিক আছে
- [ ] Save করে আবার খুললে setting থাকে
- [ ] খালি ও ভুল input-এ ভাঙে না
- [ ] Keyboard ও screen reader-এ ব্যবহারযোগ্য
- [ ] Test ও documentation আছে

## ৯. প্রাথমিক widget spec

বানানোর ক্রম অনুযায়ী সাজানো। Responsive মান মানে desktop, tablet ও mobile-এর আলাদা মান।

### সব widget-এর common setting
Margin, padding, background color, কোন device-এ লুকানো থাকবে, custom CSS class।

### ১. Heading
| Setting | ধরন | Default |
|---|---|---|
| text | text | "Your heading" |
| tag | h1 থেকে h6 | h2 |
| alignment | left, center, right (responsive) | left |
| color | color | theme থেকে |
| font size, weight | typography (responsive) | theme থেকে |

### ২. Container
| Setting | ধরন | Default |
|---|---|---|
| direction | row, column (responsive) | column |
| justify, align | select | start, stretch |
| gap | number (responsive) | 16px |
| width | boxed, full | boxed |
| background | color বা image | নেই |

### ৩. Text
| Setting | ধরন | Default |
|---|---|---|
| content | rich text (sanitize করা) | নমুনা paragraph |
| alignment | select (responsive) | left |
| color, typography | style | theme থেকে |

### ৪. Image
| Setting | ধরন | Default |
|---|---|---|
| file | media upload | placeholder |
| alt | text | খালি |
| width | number বা % (responsive) | 100% |
| alignment | select | center |
| link | URL | নেই |

### ৫. Button
| Setting | ধরন | Default |
|---|---|---|
| text | text | "Click here" |
| link | URL (যাচাই করা) | # |
| new tab | হ্যাঁ/না | না |
| variant | solid, outline | solid |
| size | small, medium, large | medium |
| color, radius | style | theme থেকে |

### ৬. Spacer
| Setting | ধরন | Default |
|---|---|---|
| height | number (responsive) | 40px |

### ৭. Video
| Setting | ধরন | Default |
|---|---|---|
| URL | শুধু YouTube ও Vimeo | খালি |
| ratio | 16:9, 4:3, 1:1 | 16:9 |
| lazy load | হ্যাঁ/না | হ্যাঁ |

Autoplay, নিজের upload করা video আর অন্য provider পরে যোগ করবেন।
