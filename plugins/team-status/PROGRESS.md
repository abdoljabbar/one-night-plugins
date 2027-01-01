# پیشرفت Team Status Pro

## هاب بصری

ادمین‌بار به هاب با آیکون، نقطهٔ حضور و بج تعداد آنلاین تبدیل شد؛ ویجت و ستون Users هم کارت و پیل گرفتند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `d10f75b`

## وضعیت‌های بیشتر

هشت پیش‌فرض گروهی (فوکوس/مرخصی) و وضعیت سفارشی ایموجی+متن اضافه شد؛ شش دکمهٔ قفل‌شده سر جایشان ماندند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `c2bfd25`

## مدت و شمارش معکوس

گزینه‌های ۱۵ دقیقه، ۲ ساعت، تا پایان امروز و این هفته اضافه شد؛ شمارش معکوس روی هاب و کارت‌ها زنده است. مقدار `7` هنوز رد می‌شود.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `f0bb52b`

## صفحه تیم و میانبر

صفحه `Users → Team` با گرید، جست‌وجو و مرتب‌سازی آمد؛ میانبر `Alt+Shift+S` پنل را باز و بسته می‌کند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `c17a050`

## مزاحم نشوید و دور از میز

چک‌باکس `DND` روی کارت‌ها بج می‌گذارد؛ بعد از ۵ دقیقه بیکاری وضعیت `Away` می‌شود و با حرکت ماوس برمی‌گردد. فلگ‌ها داخل همان متای انتخاب می‌مانند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `d482f15`

## صفحهٔ گیت‌هاب

بنر، اسکرین‌شات، `demo.gif`، `blueprint.json` و README با دکمهٔ Playground اضافه شد؛ جاب zip در `check.yml` هم هست.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `9ca56a9`

## تاریخچه وضعیت

هشت وضعیت اخیر داخل همان `_team_status_choice` ذخیره می‌شود؛ در هاب با کلیک برمی‌گردد. `get_status` همان پنج کلید ماند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `bf455b9`

## در حال ویرایش

کارت‌ها عنوان نوشتهٔ در حال ویرایش را نشان می‌دهند؛ داخل همان `_team_status_choice` و بدون لو رفتن پیش‌نویس به بقیه.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `8c1456d`

## ساعت محلی

روی هر کارت ساعت محلی هست؛ منطقهٔ زمانی و ساعات کاری اختیاری‌اند و داخل `_team_status_choice` می‌مانند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `cfdf631`

## پولیش هاب

انتخاب مدت بعد از رفرش همان پنجرهٔ باقی‌مانده را نگه می‌دارد؛ پنل روی کروم ادمین می‌ماند و فوکوس به وضعیت فعلی می‌رود. پلی‌گراند روی `main`.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `3d72846`

## آخرین بازدید

کارت‌های آفلاین «Last seen» می‌گیرند؛ زمان خروج داخل `_team_status_choice` می‌ماند و `team()` دست‌نخورده است.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `dc8f221`

## کارت خودت

بج `You` روی کارت خود کاربر آمد؛ اسکرین‌شات‌ها و `demo.gif` با ساعت محلی، آخرین بازدید و این بج تازه شدند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `d466893`

## فوکوس و جست‌وجوی خالی

تب داخل پنل هاب می‌ماند (`aria-modal`)؛ جست‌وجوی بی‌نتیجه در صفحه تیم پیام می‌دهد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `e36a99d`

## مدت سفارشی

گزینهٔ Custom دقیقه می‌گیرد (`۱۵` تا `۱۰۰۸۰`)؛ مقدار `7` هنوز رد می‌شود.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `865926b`

## فیلتر تیم در هاب

جست‌وجوی پنل هاب با `#team-status-filter` کارت‌ها را فیلتر می‌کند؛ شمار `data-team-status` روی `۶` می‌ماند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `f7e53fe`

## رنگ‌های ادمین

چیپ هاب با `--wp-admin-theme-color` و `--ts-bar` هر طرح هسته را دنبال می‌کند؛ حلقهٔ نقطه با نوار یکی است.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `c440c0c`

## کانتریبیوت و چنج‌لاگ

`README.md` بخش‌های `Contributing` و `Changelog` گرفت؛ تست گیت‌هاب هر دو تیتر را چک می‌کند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `14679ea`

## اسکرین‌شات فیلتر هاب

`hub-panel.png` و `demo.gif` فیلتر تیم را نشان می‌دهند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `6c21540`

## کارت خودت اول

کارت `You` در `team()` و در مرتب‌سازی صفحه تیم همیشه اول می‌ماند؛ شکل ردیف عوض نشده.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `f7bcd01`

## Escape فیلتر هاب

`Escape` اول `#team-status-filter` را خالی می‌کند؛ بار دوم پنل بسته می‌شود و فوکوس به لینک هاب برمی‌گردد. پیام خالی `role=status` دارد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `13f0930`

## دموی پلی‌گراند

`blueprint.json` برای مایا `deepwork`، `DND`، ساعت تهران و پست در حال ویرایش می‌گذارد؛ لئو آفلاین با آخرین بازدید است.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `b61e7f8`

## اسکرین‌شات وردپرس‌ارگ

`screenshot-1.png` تا `screenshot-3.png` در `.wordpress-org` با بخش Screenshots در `readme.txt` جور است.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `8ab1c16`

## حلقهٔ فوکوس کیبورد

دکمه‌های هاب دیگر `outline: none` ندارند؛ `prefers-reduced-motion` کل پنل را می‌پوشاند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `4b2bc64`

## پدینگ منطقی RTL

چیپ هاب و قرص ستون کاربران `padding-inline` گرفتند؛ در `RTL` پنل سمت شروع می‌ماند و فیلتر کار می‌کند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `9a9a3f6`

## Enter ذخیره می‌کند

`Enter` در `#team-status-note` وضعیت را ذخیره می‌کند؛ فیلتر و دکمهٔ ذخیره دست‌نخورده ماندند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `0b79b61`

## شمارش یادداشت

`#team-status-note-count` طول زنده را تا سقف `۶۰` نشان می‌دهد؛ `maxlength` و شمار `data-team-status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `fac5a1b`

## میان‌بر برو به تیم

لینک `Skip to the team` در هدر هاب فوکوس را به `#team-status-filter` می‌برد؛ شش دکمهٔ قفل‌شده سر جایشان ماندند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `1135f06`

## دکمهٔ بستن هاب

`#team-status-close` پنل را می‌بندد و فوکوس را به چیپ ادمین‌بار برمی‌گرداند؛ `Escape` و شمار `data-team-status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `42f54a6`

## اسکرین‌شات تازه

`hub-panel.png` و `screenshot-1.png` لینک `Skip to the team` و دکمهٔ بستن را نشان می‌دهند؛ `demo.gif` زیر ۵ مگ ماند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `f0f4009`

## هدر چسبان هاب

`.ts-panel-head` هنگام اسکرول پنل بالا می‌ماند؛ `Close` و `Skip to the team` در دید می‌مانند و شمار `data-team-status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `34b39d7`

## مرتب‌سازی فهرست هاب

`#team-status-hub-sort` فهرست تیم هاب را مثل صفحهٔ تیم مرتب می‌کند؛ کارت خودت اول می‌ماند و `#team-status-sort` تکرار نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `bfac554`

## کپی وضعیت

`#team-status-copy` ایموجی، برچسب و یادداشت را کپی می‌کند؛ `Save` و شمار `data-team-status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `143bf31`

## اسکرین‌شات با کپی

`hub-panel.png` دکمهٔ `Copy` کنار `Save` را نشان می‌دهد؛ `demo.gif` زیر ۵ مگ ماند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `c1bc127`

## فیلتر ویجت داشبورد

`#team-status-widget-filter` فهرست ویجت را مثل هاب فیلتر می‌کند؛ `#team-status-filter` و `#team-status-search` تکرار نشدند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `4604f3e`

## اسکرین‌شات ویجت

`dashboard.png` فیلتر ویجت را نشان می‌دهد؛ `demo.gif` زیر ۵ مگ ماند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `2f7d152`

## لینک صفحهٔ تیم

`#team-status-widget-team` از ویجت به `users.php?page=team-status` می‌رود؛ شمار `data-team-status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `cd15229`

## اسکرین‌شات لینک تیم

`dashboard.png` لینک `Open the Team page` را زیر کارت‌ها نشان می‌دهد؛ `demo.gif` زیر ۵ مگ ماند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `5483a10`

## لینک تیم در هاب

`#team-status-hub-team` از فهرست هاب به صفحهٔ تیم می‌رود؛ `#team-status-widget-team` تکرار نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `6087d7b`

## بج DND در ستون Users

پیل ستون Users بج `DND` نشان می‌دهد بدون اینکه ایموجی یا برچسب ذخیره‌شده را به Offline عوض کند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `64ca37b`

## مرتب‌سازی ویجت

`#team-status-widget-sort` فهرست ویجت را مثل هاب مرتب می‌کند؛ کارت خودت اول می‌ماند و `#team-status-sort` تکرار نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `8afc804`

## اسکرین‌شات DND و مرتب‌سازی

`users.png` بج DND مایا را نشان می‌دهد و `dashboard.png` کنترل `Online first` ویجت را؛ `demo.gif` زیر ۵ مگ ماند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `5c75827`

## آخرین حضور در ستون Users

آفلاین‌ها زیر پیل `.ts-user-seen` می‌گیرند؛ برچسب ذخیره‌شده Offline نمی‌شود و شکل `team()` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `0e6e20e`

## هاب دو ستونه

پنل عریض‌تر شد؛ دسکتاپ وضعیت و تیم را کنار هم نشان می‌دهد و موبایل با `#team-status-tab-you` / `#team-status-tab-team` عوض می‌کند. شمار `data-team-status` همان ۶ ماند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `7fb0415`

## وضعیت زمان‌بندی‌شده

`#team-status-plan-at` وضعیت را برای بعداً در همان `_team_status_choice` نگه می‌دارد؛ وقتی موعد برسد اعمال می‌شود و `get_status` تا آن لحظه پنج کلید می‌ماند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `438495e`

## تایم‌لاین هفتگی

تب `Week` در هاب و صفحهٔ `Users → Team` بورد هفت‌روزه می‌سازد؛ رویدادها از تاریخچه و `since` داخل همان `_team_status_choice` می‌آیند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `5ce6874`

## حضور در ویرایشگر بلوک

سایدبار `Team Status` در ویرایشگر تیم را نشان می‌دهد و همکار روی همین پست را مشخص می‌کند؛ `#team-status-editor` دکمهٔ `data-team-status` اضافه نکرد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `24a1bc3`

## واکنش ایموجی

روی کارت همکار `React` با کلیدهای `data-ts-cheer` می‌آید؛ واکنش چهار ساعت در همان `_team_status_choice` می‌ماند و `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `e2122f0`

## ظاهر روشن و تیره

هاب با `#team-status-theme` بین روشن و تیره عوض می‌شود؛ مقدار در همان `_team_status_choice` می‌ماند، پیش‌فرض تیره است و `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `0cdb9d0`

## مرخصی با بازهٔ تاریخ

`details.ts-ooo` بازهٔ `Y-m-d` را در همان `_team_status_choice` نگه می‌دارد؛ بج `.ts-ooo-badge` روی کارت و ستون Users می‌آید حتی اگر آفلاین باشد و `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `7794493`

## اسکرین‌شات‌های هاب تازه

اسکرین‌شات README و `.wordpress-org` بعد از هاب دوستونه، بورد هفته، واکنش، تم و مرخصی تازه شد؛ `hub-week.png` اضافه شد و سید کپچر متای باقی‌مانده را پاک می‌کند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `2688142`

## مرخصی روی بورد هفته

بورد `Week` هفتهٔ تقویمی سایت را نشان می‌دهد و بازهٔ `.ts-week-ooo` را روی روزهای هم‌پوشان می‌گذارد؛ شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `809e7c7`

## بورد هفتهٔ خوانا

ستون‌های هفته بلندتر شدند، `#team-status-theme` فقط یک آیکون نشان می‌دهد، و `seed_demo_week` فقط برای Playground و اسکرین‌شات تاریخچه می‌نویسد نه روی فعال‌سازی.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `15c1211`

## پوشش همکار در مرخصی

با `#team-status-ooo-cover` می‌شود همکار پوشش‌دهنده را در همان `_team_status_choice` نام برد؛ روی کارت و ستون Users متن `Covered by` / `Covering` می‌آید و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `8347338`

## برنامه روی بورد هفته

وضعیت زمان‌بندی‌شده به‌صورت `.ts-week-plan` روی بورد هفتهٔ تقویمی می‌آید؛ داده از همان `plan` داخل `_team_status_choice` است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `3fcc5fe`

## حضور در فهرست نوشته‌ها

ستون `Here` روی فهرست Posts و Pages نشان می‌دهد چه کسی همان نوشته را باز کرده؛ از `screen` داخل `_team_status_choice` است، پیش‌نویس لو نمی‌رود و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `4180294`

## خلاصه امروز

برنامه `Today` بالای بورد هفته تعداد آنلاین، مرخصی و وضعیت زمان‌بندی‌شدهٔ همان روز تقویم سایت را نشان می‌دهد؛ از `ooo` و `planWeek` است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `887f6b4`

## جست‌وجوی وضعیت

با `#team-status-command` می‌شود از روی برچسب پیش‌فرض‌های اضافه را پیدا و ذخیره کرد؛ نتایج `data-ts-command` هستند نه دکمهٔ قفل‌شده، و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `9c6b225`

## نوار روز تو

`#team-status-day` روی هاب ساعت کار، الان، برنامهٔ امروز و مرخصی را روی یک خط ۲۴ساعته نشان می‌دهد؛ از همان `_team_status_choice` است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `ca596e9`

## چیپ فیلتر وضعیت

چیپ‌های `All` / `Online` / `OOO` و برچسب‌های دیده‌شده روی `#team-status-hub-chips` و `#team-status-page-chips` فهرست را فیلتر می‌کنند؛ آفلاین‌ها `Lunch` لو نمی‌دهند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `1520978`

## بورد روز تیم

`#team-status-hub-days` و `#team-status-page-days` برای هر نفر یک خط ۲۴ساعته از ساعت کار، مرخصی و برنامهٔ امروز می‌کشند؛ از `times` / `ooo` / `planWeek` است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `a1dd307`

## صف برنامه

بعد از برنامهٔ بعدی می‌شود تا ۳ وضعیت دیگر را در `#team-status-queue` صف کرد؛ `POST /queue` داخل همان `_team_status_choice` است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `e9b7a4c`

## تکرار برنامه

`#team-status-plan-repeat` وضعیت زمان‌بندی‌شده را روزانه یا هفتگی جلو می‌برد؛ روی همان ردیف `plan` داخل `_team_status_choice` است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `95ca310`

## برنامهٔ هفته

`#team-status-hub-next` و `#team-status-page-next` وضعیت‌های زمان‌بندی‌شدهٔ همین هفته را به ترتیب زمان نشان می‌دهند؛ از `planWeek` است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `fc957c8`

## ساعت کار روی هفته

روی هر روز بورد هفته نوار جمع‌وجور ساعت کار با `.ts-week-hours` می‌آید؛ از همان `times` است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `f2d61e5`

## حضور روی پروفایل

`#team-status-profile` کارت حضور را روی `profile.php` و `user-edit.php` نشان می‌دهد؛ وضعیت ذخیره‌شده، ساعت کار و OOO از همان `_team_status_choice` است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `f3eccc3`

## محل کار

`#team-status-place` با `data-ts-place` محل کار را روی کارت‌ها و ستون Users نشان می‌دهد؛ کلید `place` داخل `_team_status_choice` است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `40aa1d6`

## ساعت جهانی

`#team-status-hub-world` و `#team-status-page-world` یک ساعت زنده برای هر منطقهٔ زمانی تیم نشان می‌دهند؛ از همان `times` است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `35fb26c`

## الان آزاد

`#team-status-hub-free` و `#team-status-page-free` کسانی را نشان می‌دهد که آنلاین‌اند و DND / OOO / خارج از ساعت / وضعیت تمرکز نیستند؛ از همان حضور است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `55dbf4c`

## فید فعالیت

`#team-status-hub-feed` و `#team-status-page-feed` تازه‌ترین تغییر وضعیت‌های همین هفته را نشان می‌دهند؛ از همان تاریخچه است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `aa6ccab`

## صحنه‌ها

`#team-status-scenes` با `data-ts-scene` وضعیت و مدت و DND را یک‌جا اعمال می‌کند؛ کاتالوگ جدا از `statuses()` است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `2456417`

## تقویم ماه

`#team-status-hub-month` و `#team-status-page-month` مرخصی و برنامه‌های همین ماه را روی گرید نشان می‌دهند؛ از همان OOO و صف است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `1e43e3a`

## فهرست دیدگاه‌ها

ستون `Here` روی `edit-comments.php` کسانی را نشان می‌دهد که روی پست والد هستند؛ کلاس `.ts-comment-editors` است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `0f2163a`

## کار با همکار

`#team-status-pair` همکار pairing را در همان `_team_status_choice` نگه می‌دارد؛ نشان `.ts-pair-badge` و نوار `#team-status-hub-pairs` است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `8209b39`

## تمرکز امروز

`#team-status-standup` خط روزانه را در همان `_team_status_choice` نگه می‌دارد؛ با عوض شدن وضعیت پاک نمی‌شود، روز بعد خالی می‌شود، و نوار `#team-status-hub-standup` است. شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `d61825c`

## کمک لازم دارم

`#team-status-help` پرچم را در همان `_team_status_choice` نگه می‌دارد؛ نشان `.ts-help-badge` و نوار `#team-status-hub-help` است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `561938c`

## روتین

`#team-status-routines` تا سه ترکیب وضعیت و مدت و `DND` را در همان `_team_status_choice` نگه می‌دارد؛ دکمه‌ها `data-ts-routine` هستند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `c4de72a`

## برگشت کی

نوار `#team-status-hub-back` زمان برگشت از مدت، `OOO` یا ساعات روزانه را نشان می‌دهد؛ خط `.ts-card-back` روی کارت‌هاست و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `9bc93cb`

## ساعات هر روز هفته

`#team-status-hours-days` پنجره یا روز تعطیل را در همان `_team_status_choice` نگه می‌دارد؛ بورد هفته با `data-ts-w` رسم می‌شود و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `586c63d`

## ساعات مشترک

نوار `#team-status-hub-overlap` تقاطع ساعات امروز را از همان متای ساعات می‌سازد؛ `OOO` و روز تعطیل بقیه را تنگ نمی‌کنند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `38e00e7`

## تقویم تیم

`GET /team-status/v1/calendar` فایل `ICS` را از `OOO` و برنامه‌ها می‌سازد؛ دکمه‌های `#team-status-hub-ics` و `#team-status-ics` دانلود می‌کنند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `a1fb7ff`

## تعطیلات تیم

`#team-status-hub-holidays` تاریخ‌های مشترک را در option سایت نگه می‌دارد؛ بورد هفته و ماه و فایل `ICS` علامت می‌زنند، ساعات مشترک آن روز خالی است، و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `38347af`

## ساعات مشترک هفته

نوار `#team-status-hub-meet` تقاطع ساعات هر روز هفته را از ساعات، `OOO` و تعطیلات می‌سازد؛ روز تعطیل یا روز off خالی است و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `6410880`

## کجا کار می‌کنیم

بورد چهارستونهٔ `#team-status-hub-where` هم‌تیمی‌ها را با همان `place` در دفتر، خانه، ریموت و سفر گروه‌بندی می‌کند؛ ستون خالی می‌ماند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `578fbdb`

## آن‌کال

نوار `#team-status-hub-duty` شیفت‌های مشترک را در option سایت نگه می‌دارد؛ کارت‌ها، بورد هفته و فایل `ICS` علامت می‌زنند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `ba65640`

## این هفته کی هست

بورد `#team-status-hub-avail` هر هم‌تیمی را روی هفت روز از ساعات، `OOO`، تعطیلات و آن‌کال نشان می‌دهد؛ شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `234aeed`

## اتاق تمرکز

نوار `#team-status-hub-rooms` اتاق‌های نام‌دار را در option سایت نگه می‌دارد؛ کارت‌ها نشان `.ts-room-badge` می‌گیرند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `d09e700`

## اسکادها

چیپ‌های `#team-status-hub-squads` اسکاد را داخل `_team_status_choice` نگه می‌دارند؛ کارت‌ها نشان `.ts-squad-badge` می‌گیرند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `14ed35d`

## نوت تیمی

نوار `#team-status-hub-bulletin` یک خط مشترک را در option سایت نگه می‌دارد؛ شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `0cc323f`

## مهارت‌ها

چیپ‌های `#team-status-hub-skills` مهارت را داخل `_team_status_choice` نگه می‌دارند؛ کارت‌ها نشان `.ts-skill-badge` می‌گیرند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `8e7a990`

## مسدودکننده‌ها

نوار `#team-status-hub-blocks` تا سه خط را داخل `_team_status_choice` نگه می‌دارد؛ کارت‌ها نشان `.ts-block-badge` می‌گیرند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `8ea2501`

## دیوار تیم

صفحه `#team-status-wall` گرید تمام‌صفحه است؛ متای اضافه ندارد و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `f076225`

## چیدمان تیم

هاب و `Users → Team` اول فهرست افراد را نشان می‌دهند؛ بوردها در `#team-status-hub-now` / `-together` / `-around` می‌مانند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `c9db4ea`

## تحویل‌کار

فیلد `#team-status-ooo-handover` نوت را داخل `ooo` در `_team_status_choice` نگه می‌دارد؛ پوشش‌دهنده آن را در `#team-status-covering` می‌بیند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `daa8a55`

## چیدمان وضعیت

دکمه `#team-status-save` کنار وضعیت می‌ماند؛ بقیه در `#team-status-you-now` / `-away` / `-work` می‌مانند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `e15172d`

## آرام بعد از ساعت کار

چک‌باکس `#team-status-quiet` بج `.ts-quiet-badge` را بعد از ساعت کار نشان می‌دهد؛ فلگ داخل `_team_status_choice` می‌ماند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `17a577f`

## چیدمان هفته

هاب و `Users → Team` اول بورد هفته را نشان می‌دهند؛ بوردها در `#team-status-hub-week-now` / `-together` / `-around` می‌مانند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `d26ff5b`

## رانندگی پست

`#team-status-drive` پست را داخل `_team_status_choice` نگه می‌دارد؛ تحویل با `#team-status-drive-send` به `#team-status-inbox` می‌رود و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `aa1c64f`

## راه‌اندازی اول

`#team-status-setup` وضعیت، ساعت کار و محل کار را قدم‌به‌قدم می‌برد؛ فلگ داخل `_team_status_choice` می‌ماند و شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `52b3ab6`

## نسخه ۲٫۰٫۰

صفحهٔ پلاگین در `plugins/team-status/README.md` است؛ مشترک REST را نمی‌بیند و فقط یک آیکون تم دیده می‌شود. شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `05ee958`

## اسکرین‌شات ۲٫۰٫۰

هاب، صفحهٔ تیم، ستون `Users` و `demo.gif` از محصول زنده گرفته شد؛ بنر طراحی‌شده `1544×500` ماند.
آخرین خط تست: `PHASE 6 PASSED`
کامیت: `aef5507`

## صفحهٔ مجموعه

`README.md` ریشه چهار کارت پلاگین است؛ `Scroll Meter` و `Pocket Tools` و `Promise Keeper` با ادغام `new-plugins` آمدند. از این به بعد `verify` به‌جای `./check 6`.
آخرین خط تست: `COLLECTION VERIFY PASSED`
کامیت: `1db86a5`

## نمای مجموعه

صفحهٔ گیت‌هاب چهار تصویر محصول دارد؛ مسیر ماشین از README برداشته شد و جاب `landing` در `check.yml` فایل‌ها را چک می‌کند.
آخرین خط تست: `COLLECTION VERIFY PASSED`
کامیت: `99cfd16`

## لندینگ تمیز

نوار لینک چهار پلاگین بالای بنر است؛ نصب از زیپ `Actions` است نه Playground؛ `Pocket Tools 4.0.0` از `new-plugins` آمد.
آخرین خط تست: `COLLECTION VERIFY PASSED`
کامیت: `9ec658a`

## نام فیلدهای هاب

`#team-status-custom-label` و ساعت هر روز هفته `aria-label` گرفتند؛ Playwright فیلد بی‌نام را رد می‌کند. شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `COLLECTION VERIFY PASSED`
کامیت: `6db54f5`

## ادغام new-plugins

`Scroll Meter 4.1.0` و `Pocket Tools 4.1.0` و `Promise Keeper 4.0.0` روی `main` آمدند؛ کارت لندینگ هم‌خوان شد.
آخرین خط تست: `COLLECTION VERIFY PASSED`
کامیت: `ae6dcfc`

## کش فهرست تیم

`team()` داخل همان درخواست دوباره ساخته نمی‌شود؛ نوشتن `choice`/`seen` کش را می‌ریزد. Heartbeat حدود `3.5ms` شد (قبلاً `12.8ms`). شکل `team()` / `get_status` عوض نشد.
آخرین خط تست: `COLLECTION VERIFY PASSED`
کامیت: `2218442`
