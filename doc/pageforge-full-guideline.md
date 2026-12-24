# PageForge: পূর্ণ Guideline

## ০. বর্তমান অবস্থা
- ধাপ ১ (Skeleton) ও ২ (Core) শেষ
- Editor-এ ৭টা block: Heading, Text, Image, Button, Video, Container, Spacer
- যাচাই বাকি থাকলে করবেন: public rendering, fresh app-এ install, save করে reload

**নিয়ম:** প্রতিটি ধাপের "শেষ হওয়ার শর্ত" পূরণ না হলে পরের ধাপে যাবেন না।

## ১. Public rendering
- প্রতিটি block-এর Blade view, আর nested container-এর জন্য recursive renderer
- Server-side যাচাই: URL, color, video ID, rich text
- Publish করা content draft থেকে আলাদা
- HTML ও CSS cache, নতুন publish-এ cache বাতিল

**শেষ হওয়ার শর্ত:** editor আর public page একই রকম দেখায়; draft বদলালে live পেজ বদলায় না।

## ২. Style system (সবচেয়ে গুরুত্বপূর্ণ)

সব widget একই style group ব্যবহার করবে:

| Group | Setting |
|---|---|
| Spacing | margin, padding |
| Size | width, max width, min height |
| Typography | family, size, weight, line height, letter spacing |
| Color | text, link, hover |
| Background | color, gradient, image |
| Border | width, style, color, radius, shadow |
| Advanced | z-index, CSS class, element ID, device অনুযায়ী লুকানো |

**Data-র নিয়ম:**
- content, style আর advanced আলাদা রাখবেন
- Responsive মান: desktop মূল; tablet ও mobile না দিলে বড় device থেকে নেবে
- মানের সাথে unit রাখবেন (px, %, rem)
- প্রতিটি element-এর স্থায়ী ID থাকবে, CSS সেই ID ধরে তৈরি হবে
- Schema version আর migration থাকবে
- Editor ও public page-এ CSS তৈরির নিয়ম একই হবে, দুটো একই test data দিয়ে মিলিয়ে দেখবেন

**শেষ হওয়ার শর্ত:** ৭টা block-এই style panel কাজ করে, তিন device-এ ঠিক থাকে, পুরনো পেজ ভাঙে না।

## ৩. Editor অভিজ্ঞতা
- Settings panel: Content, Style, Advanced
- Undo/redo, outline, viewport preview (Puck-এর সুবিধা ব্যবহার করুন)
- Inline editing, rich text
- Autosave, unsaved সতর্কতা, preview link
- Draft, publish, unpublish, schedule
- Revision দেখা ও restore
- দুজন একসাথে edit করলে overwrite আটকানো

**শেষ হওয়ার শর্ত:** code না জানা একজন কোনো সাহায্য ছাড়া একটা landing page বানিয়ে publish করতে পারে।

## ৪. Design system
- Global color ও font, এক জায়গায় বদলালে সব পেজে বদলাবে
- Container বা পুরো পেজ template হিসেবে save ও insert
- ২, ৩, ৪ column-এর preset
- Template import/export
- কয়েকটা starter template

## ৫. Media ও আরও widget
- Media library: upload, search, alt text, file type ও size যাচাই
- প্রথমে: Divider, Icon, Icon Box, Gallery
- তারপর: Accordion, Tabs, Testimonial, Pricing Table, Slider
- শেষে: Form (validation, spam protection, email, submission সংরক্ষণ)

## ৬. Developer extension
- PHP class ও Blade view দিয়ে custom widget
- Field-এর তালিকা থেকে editor panel তৈরি, server থেকে preview
- Publish, save ইত্যাদিতে event
- Widget বানানোর documentation

**শেষ হওয়ার শর্ত:** package-এর code না বদলে, npm না চালিয়ে নতুন widget যোগ হয়।

## ৭. Theme builder
- Header ও footer
- Single, archive, 404 template
- Display condition, একাধিক মিললে কোনটা অগ্রাধিকার পাবে
- Dynamic data: host app কোন model ও field দেখাবে তা নিজে register করবে
- Loop widget

## ৮. Performance, security, accessibility
- শুধু ব্যবহৃত asset load, কম wrapper, image lazy load
- Edit ও publish আলাদা permission
- Custom HTML/CSS শুধু বিশ্বস্ত role-এর জন্য
- Keyboard ব্যবহার, contrast, alt text, heading-এর ক্রম
- SEO: title, description, social image

## ৯. Release
- [ ] সমর্থিত PHP ও Laravel version-এ CI
- [ ] Browser test: বানানো, save, publish, দেখা
- [ ] পুরনো version থেকে upgrade test
- [ ] Install guide, widget guide, changelog
- [ ] License যাচাই ও Packagist release

## ১০. প্রথম release (v1.0)-এ কী থাকবে
ধাপ ১ থেকে ৪, media library আর কয়েকটা নতুন widget। Custom widget API v1.x-এ, theme builder, popup ও e-commerce v2-তে।
