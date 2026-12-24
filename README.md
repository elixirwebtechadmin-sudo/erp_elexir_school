# Elexirweb Tech School ERP (CodeIgniter 4)

A multi-school ERP on **CodeIgniter 4.7** with **MySQL 8 / MariaDB 10.6+**. It has three panels, all in the Elexirweb theme, working on phones and in dark mode:

| Panel | Address | Who signs in, and with what |
|---|---|---|
| **Super admin** | `/login` → `/super-admin` | The Elexirweb team (super admin, accounts, BDE, telecaller, support), with their **email** |
| **School admin** | `/s/{school}` → `/s/{school}/admin` | The school admin, with their **email** |
| **Parent / student** | `/s/{school}` → `/s/{school}/parent` | Parents with their **mobile number**; students with their **admission number** |

`/` is the common sign-in page: search your school, then sign in. Every school also has its own branded page, `/s/{web-name}` (e.g. `/s/sunrise-public-school`), showing its logo, colour and details.

## What works

**Super admin**
- **Overview:** dashboard with the main numbers.
- **Schools:** onboarding with logo, package, billing and the school admin login, plus each school's login link.
- **Sessions:** add academic sessions.
- **Receipts:** automatic, pro-rata, with GST, payments and print.
- **Students:** search across every school.
- **Packages & billing.**
- **Leads:** for BDE and telecaller.
- **Module types:** Default or Custom pages per school.
- **Users & roles:** with permissions.
- **Activity log.**
- **Company settings:**
  - your company's name, logo, tagline, address, phone, email, website, GSTIN and receipt payment details
  - they appear in the super admin panel, on receipts, in the footer of every school admin and parent page, and on the login pages
  - the **helpline number** (and its hours) appears **only on the login pages**

**School admin.** The full 27-item menu is there. Items not built yet show their icon and open a "coming soon" page. These work today:
- **Student Mgmt → Import Students** and **Staff Mgmt → Import Staff** (bulk insert from Excel):
  - Download the template (with an “Allowed values” sheet), or use your own sheet: columns are matched by heading (“Name of Student”, “Sex”, “DOB”, “Father's Name”, “Mobile No”… all work) and the header can be on any of the first 20 rows
  - Every row is checked first and listed with its sheet row number and every problem; nothing is saved until all rows are fine. “Download problem rows” gives just those rows with the reason, to fix and upload again
  - Values are tidied: M/Boy → Male, obc → OBC, B +ve → B+, “I”, “Class 1”, “1st” → class 1, “1-A” in the Class column, many date formats and Excel date cells
  - Students: admitted like Add student (admission no. typed or automatic, roll no. kept or next free, class capacity checked, session to admit into, New/Old). Parents are matched by mobile: the same mobile in the file, or one that already belongs to a parent, makes siblings under one parent login; parent Aadhaar is optional. Students already in the school (same name, date of birth and parent mobile, or admission no.) are skipped. At the end, download the new logins and passwords once (never logged)
  - Staff: added like Add staff with an automatic Staff ID when empty; staff type guessed from the designation when empty (Driver, Peon… → Non-Teaching); new designations can be added from the sheet; staff with the same mobile are skipped; staff without an email are added without a sign-in
  - Saved in batches with a progress bar (100 students in about 6 seconds), up to 3,000 rows per file
- **School Calendar:** add events, celebrations and holidays, each with a from and to date, who it's for (everyone, students, staff or parents) and details.
  - Month view (click a day to add, click an event to change or delete it; holidays shade the days) and a list with filters, search, bulk delete and Excel export
  - **Excel import:** download the template, or use any sheet with Title, Type, From, To, For and Details columns. Dates as 26-01-2027, 26/01/2027, 2027-01-26 or real Excel dates; To can be empty for one day. Every row is checked first and shown with its sheet row number and the problem; events already in the calendar are skipped
  - Shown on the dashboard calendar
- **Dashboard:** students, classes, parents, logins, class-wise strength, recent admissions.
- **Configuration → Academic Session:** each school switches sessions on or off and picks the session it works in. Schools can be on different sessions, and switching a session on copies last year's classes.
- **Configuration → Academic Session → Months:**
  - every session lists the school's 12 months, from its start month to its end month (e.g. April 2026 → March 2027)
  - each month has: full collection, fees collection and transport collection (Yes/No), due date, and fine amount with fine type (per day late, or once a month)
  - summary boxes for total months, fees, transport and months with a fine
  - add, edit and remove months; "use the same settings for every month"; and **Generate**, which adds the missing months with default settings or copies them from another session
  - months are created automatically when a session is switched on, copying the last session's settings
- **Configuration → Classes & Sections:** classes and sections are created once (add, rename, reorder, seats, delete when unused). Then, **per session**:
  - every class and every section has its own on/off switch; changes save straight away and only affect that session
  - "All on / All off" for one class's sections, and "Switch all on / off" for the whole session
  - seats can be changed for one session only (leave empty to go back to the usual number)
  - a class or section with students in that session can't be switched off
  - you can copy the setup from another session; admissions only offer classes and sections that are on
- **Configuration → Subjects:**
  - add subjects with a short name, full name and type: **scholastic**, **co-scholastic**, **practical** or **other**; edit, delete (not if the subject has exam marks), search and filter by type
  - "Quick start" adds about 25 common Indian school subjects in one click
  - **Assign to classes:** pick a session and a class, tick **Apply to all sections** or choose single sections, then tick subjects (grouped by type, with "Select all")
  - a table shows what every section studies in that session; copy all assignments from another session, and a newly switched-on session copies the last one automatically
- **Configuration → Student Masters:** the school's own lists for the student form
  - **Caste & Sub-caste:** add castes; add sub-castes (one or many at once) under a caste or **without a caste**; rename (updates students too), move, remove; "Add common castes"
  - **Religion, Category, Gender:** add, rename (updates students), delete when no student uses it
  - **Houses:** name and colour; used by House Assign, the bulk grid and the student form
- **Student Mgmt → Add Student:** full registration form, in sections:
  - student type: **New student** (admission no. generated automatically) or **Old student** (already studying: type their existing admission no. and original admission date)
  - personal info with **photo and crop**, Aadhaar (stored only as a secure code + last 4 digits), religion, category, caste and sub-caste (**search, or add a new one on the spot**), blood group, mother tongue, address
  - academic info: class & section, roll no., admission no., admission / registration date, register no., STS no.
  - father and mother details; choose whose mobile becomes the parent login
- **Student Mgmt → View Students:** server-side list with status tabs (All, Active, Disabled, TC issued), **Fee defaulters** filter, fee due column, CSV export; row actions: edit, print profile, enable / disable, TC & certificates
  - student page: all details, **Edit**, **Disable / Enable** (switches the student login off/on, records kept), **Print profile**
  - **Certificates** with serial numbers, reprint and cancel, printed on the school letterhead (A4): **Transfer Certificate** (marks the student as left and switches the login off; cancelling brings them back), **Bonafide**, **Travel NOC**, **Fee Defaulter Notice** (overdue fee heads worked out automatically)
- **Student Mgmt → Bulk Update:** columns: name, **section** (move students between sections), roll, admission no., username, gender, date of birth, **house**, **Aadhaar** (type 12 digits to replace; only the last 4 are shown), father’s and mother’s name and number, address, religion, category, caste, sub-caste and more. A whole class or section in a spreadsheet-like grid: type, **paste a block from Excel / Google Sheets**, "Fill" a whole column, Enter / arrows to move, download for Excel; changed cells are highlighted, problems are shown in red and nothing is saved until all are fixed
- **Student Mgmt → Caste / Category:** the same grid with only religion, category, caste, sub-caste, APL/BPL and nationality, class by class
- **Student Mgmt → House Assign:** pick a class or all classes; live counts per house; **Auto assign equally** (balanced by class and gender, for students without a house or everyone); change any student by hand; save. Houses (name and colour) are set up in Student Masters → Houses
- **Staff Mgmt:**
  - **Add Staff:** personal (name, gender, email, phone, WhatsApp, date of birth, spouse, Aadhaar, blood group, address), qualification & designation (staff ID auto `SPS-0001`, designation from the master, staff category Teaching / Non-Teaching, department), bank & employment (account no., IFSC, bank, PAN, UAN, joining date, salary start month, relieving date, mode of payment SB / OB / Cash, employment category e.g. LA / LAP / Vol / DW, account status), photo and signature with crop
  - **All Staff:** every column (staff ID, name, gender, department, designation, qualification, address, phone, WhatsApp, email, DOB, DOJ, blood group, spouse, bank, IFSC, bank name, Aadhaar (last 4), PAN, mode of payment, employee category, UAN, salary start month, relieving date, signature); filters by designation and category; Copy / Excel / CSV / Print; edit and disable
  - **Disabled Staff:** a separate list of staff whose login is off (with the reason); enable brings them back
  - **Designations:** the school's own list (starts with 21 common ones); add, rename (updates staff), delete when unused
- **Configuration → Class Teacher:** for each session, choose the class teacher of every section (all classes on one page, grouped by class, with student counts). It shows how many sections are covered, notes when one teacher has more than one section, has a search, and can copy from another session
- **Configuration → Subject Teachers:** class by class, a grid of the subjects each section studies × sections; choose the teacher for each one, “Same for all sections” per row, ticks on class tabs when every subject has a teacher, copy all classes from another session. **Teacher workload** lists each teacher's class-teacher sections and subjects with sections. Removing a subject from a section also removes its teacher there; disabled staff can't be newly assigned
- **Attendance** (class, bus and hostel):
  - **Menus:** every screen has its own menu item (no tabs inside pages): **Attendance Mgmt** (class: mark, daily, monthly, yearly, from–to), **Bus Attendance** (mark, bus daily / monthly / yearly / from–to) and **Hostel Attendance** (mark, hostel daily / monthly / yearly / from–to)
  - **Marking:** Attendance Mgmt → Mark Class Attendance (per section: P Present, A Absent, L Leave, H Holiday), Bus Attendance → Mark Bus Attendance (per bus trip, pickup and drop: P / A), Hostel Attendance → Mark Hostel Attendance (per building, night and morning roll call: P / A / L on leave). Everyone starts as Present; “All present / absent / leave” buttons, remarks, previous / next day, no future dates. **Holiday is never per student:** “Holiday for the whole section” marks every student H, and “Whole school holiday” marks every section for the day (and can be removed). The marking page shows strength, present / absent / leave with %, the class teacher and who took attendance. A side list shows which sections, trips or buildings are done for the day
  - **Reports** for each type, separately: **Daily** (counts per section / trip / building, and every student’s status with absent / not-marked filters), **Monthly** (student × day sheet with totals and %, Sundays shaded, Excel / print), **Yearly** (student × month: present / working days and %), **From – To** (any dates: days marked, present, absent, leave, %, “below x%” filter, overall totals, CSV)
  - Attendance % = Present ÷ (Present + Absent + Leave); holidays don’t count. Below 75% is shown in red. Class attendance keeps each student’s attendance % up to date for the parent panel
- **Communication** (side menu: Circulars, Notices, Assignments, Homework, Diary Notes). Each one has **Compose / Sent / Inbox / Trash** buttons at the top, all limited to that module:
  - **Compose:** the module decides the type (no type buttons); subject (for assignment / homework / diary); title up to 200 characters; rich text with bold, italic, underline, strike, headings, bullet and numbered lists, quote box, line, links (Ctrl+K), clear formatting, undo / redo. Text pasted from Word, Google Docs or web pages keeps its bold / italic / underline, lists and links; web addresses you type or paste become clickable links. Up to **5 attachments, 10 MB each** (PDF, images, Word, Excel, PowerPoint, text), drag and drop
  - **Send to** the whole school, ticked classes / sections (tick a class to take all its sections), or chosen students (search by name, admission no. or mobile). **Notices and Circulars** can also go to a **student group**: new students, hostel students, new hostel students, all bus students, new bus students, the students of one bus (all its trips) or of one trip (pickup or drop); each option shows how many students it reaches. “New” = admitted as New and not enrolled in any earlier session (migration 22). It goes to the **active students of the current session at the moment you send**; the page shows how many will get it before you send
  - **Replies:** switch “Families can reply in the app”, with an optional last date and time (on by default for assignments)
  - **Tracking** for every message: received, **read (opened)** with %, **unread**, **seen in the list but not opened**, **not seen**, replied, and total opens. Per student: when they saw it, first and last opened, how many times, opened by Parent or Student, and their replies with files. Filter by status or section; read % per section; Copy / Excel / CSV / Print. “Copy text” copies the message with its formatting and links
  - **Lists** per type with read x / N and % bar, replies x / N and the last date, new-reply badges; select many to move to trash
  - **Inbox:** replies from families, unread first and in bold; opening one marks it read
  - **Trash:** families can’t see trashed messages; restore, or delete forever (also deletes files, tracking and replies)
  - **Safety:** the message HTML is cleaned on the server (only formatting tags and http / https / mailto / tel links, which open in a new tab); scripts, styles and event attributes are removed. Files are checked by type and content and stored outside the public folder (`writable/uploads/messages/{school}`); only that school’s staff and the families the message went to can open them
- **Timetable Setup** (Period Master, Subject Availability, Class Availability, Teacher Settings, Combined Periods, Generate Settings) and **Timetable** (Generate Timetable, Timetable Editor, Class / Teacher / Full School Timetable, Leave & Substitutes):
  - **Period Master:** the school day as rows (Assembly, Attendance, Period, Tea Break, Lunch, Other) with minutes; set the start time and every start / end time is worked out. Drag to reorder; untick a day on a row to leave it out that day (short Saturday); “All periods: set minutes”; a **quick builder** (assembly, attendance, number of periods, period length, tea break and lunch after period n). Day-at-a-glance preview for each working day
  - **Subject / Class Availability:** a days × periods grid per subject or class; tap a cell, a day or a period number to switch it off (e.g. Games only in the last periods, Nursery goes home after period 5)
  - **Teacher Settings:** most periods a day / a week, subjects and classes they can teach (used when Configuration has no subject teacher for a class), availability grid; shows their class-teacher section and what Configuration gives them
  - **Combined Periods:** for subjects where students of some sections split by their choice at the same time, e.g. **Science PCM / PCB for 3-A + 3-B**: PCB students of both sections sit in 3-A with one teacher, PCM students sit in 3-B with another. Set the sections, periods a week, the subject it replaces (e.g. Science: its own periods in those sections are not used), and the options with their teacher and where they sit (a section’s classroom or another room). Quick starts for PCM / PCB, a second language, electives. **Students’ choices:** tap PCM / PCB per student, or set a whole section at once; counts against seats; students without a choice are flagged.
    - The generator places each combined period in **all its sections at the same time**, keeps every option teacher busy then, and respects availability, daily / in-a-row limits and same-subject-per-day; it is made only when all its sections are being made
    - Editor: shown as ⇄; moving, locking or taking it out works on all its sections together (lessons in the other sections swap with it); the save refuses a combined period missing from one of its sections; teacher clashes include option teachers
    - Class / full-school timetables show the options with teachers and rooms; teachers see “PCM · 3-A + 3-B · in 3-B”; parents and students see their own option, teacher and “Go to 3-B classroom” (or “Choice not set yet”)
    - Leave & Substitutes: an absent option teacher’s period needs cover in that option’s room (e.g. “3-A · PCB (Sci PCM/PCB, 3-A+3-B)”)
  - **Generate Settings:** tick the classes / sections to make, periods per week per subject (with each subject’s teacher from Configuration → Subject Teachers, or the teacher that will be picked), “Fill suggested”, “Copy section A to all”, totals against the periods the class really has, and a readiness check (no teacher, too many periods, teachers over their limit). Rules: **class teacher takes Period 1 every day** in their own section; **practical subjects (type Practical) never at the same time school-wide**; most periods of one subject a day; most periods in a row for a teacher
  - **Generate:** makes 1–5 options (quick ~10 s or thorough ~30 s), trying hundreds of orders and keeping the best: no teacher in two places, all availability respected, limits kept; scored on lessons placed, class teacher in Period 1, same subject twice a day and teacher gaps. Each option shows these numbers, any lessons it could not place and any limit it had to bend (named, with day and period). **Every timetable is kept** (Draft / In use / Saved); Apply one (the one before moves to Saved), Copy, Rename, Delete. Generating for only some classes keeps the other classes’ periods from the timetable in use. **Regenerate keeping locks** keeps locked periods exactly where they are
  - **Timetable Editor:** the full school sheet by day (all sections × periods) or by class (days × periods). Drag a period onto another of the same class to swap; while dragging (or after tapping a period) every target shows green (free swap), amber (allowed but breaks a rule) or red (teacher busy then). Tap-to-swap works on phones. “To place” tray for lessons not on the sheet. Per period: change subject / teacher (the list shows who is free or busy where), lock / unlock, clear. Highlight a teacher and lock / unlock all their periods. Live list of clashes and warnings with jump-to, undo / redo (Ctrl+Z / Ctrl+Y), save (Ctrl+S); saving with a teacher clash is refused
  - **Class / Teacher / Full School Timetable:** of the timetable in use (or any saved one), with breaks and times; print one or all (one per page, landscape)
  - **Leave & Substitutes:** mark a teacher on leave for a day or a range, whole day or chosen periods; their periods from the timetable in use are listed with the free teachers ranked (★ best: teaches the subject, teaches the class, lightest day, fewest covers this week); give each to a substitute, or “no substitute” with a note, or **fill all with the best free teacher** (never two places at once); print the substitution sheet. Removing a leave cancels its substitutes
  - Migration 24 (tt_settings, tt_slots, tt_loads, tt_blocks, tt_teachers, tt_versions, tt_entries, tt_leaves, tt_subs)
- **Teacher sign-in:** the sign-in page has a **Teacher** tab (email + password, set in Login Mgmt → Staff Logins). Teachers see only their own page: today’s periods with times (cover duties marked COVER, periods others cover while they are on leave), coming cover duties, their week and their leave days. They can’t open the admin panel
- **Login Mgmt** (Student Logins, Parent Logins, Staff Logins):
  - Every login with its **user ID** (students: admission no.; parents: mobile; staff: email) with a copy button, on / off, “no password yet”, and last sign-in; tiles for signed in (30 days), never signed in, no password, switched off; filter by class; search; Excel / CSV
  - **Reset password** for one login (make a new one, or type one: 6+ characters with letters and numbers) or **many at once** (select, “Reset passwords”); each gets its own easy-to-read password. The new passwords are shown **once** with Copy all, **Print slips** (school, sign-in link, tab, user ID, password) and a **WhatsApp** button per person. Resetting also switches the login on. Passwords are never written to the activity log
  - **Switch logins on / off** (one or many; you can’t switch off your own, and one School Admin always stays on)
  - Staff: set or change the **sign-in email** (checked to be unique). Only School Admin logins open the admin panel for now; teacher logins are kept ready for a staff panel
- **Library Mgmt** (Books, Import Books, Issue Book, Return Book, Issue / Return Register, E-Books, Library Settings):
  - **Books:** add a book by hand (title, author, ISBN, publisher, edition, year, category, language, subject, class, rack, price, pages) with any number of **copies**; each copy gets its own **accession number**, automatic (1, 2, 3… with an optional prefix like LIB-) or written by you (“101-105, 110”, “B101-B110”). Hand-written numbers don’t move the automatic series. Copies window: add more copies, mark a copy Lost / Damaged / Withdrawn / Available, delete a copy that was never issued. Search finds title, author, ISBN or an exact accession number; Excel / CSV export
  - **Import Books:** Excel (.xlsx, .xls), CSV or ODS read in the browser (bundled SheetJS); columns matched by name in any order (Title needed; Author, ISBN, Publisher, Edition, Year, Category, Language, Class, Rack, Price, Pages, Copies, Accession No, Note). Every row is checked first (empty title, bad copies, accession numbers already used or repeated in the file); rows with problems are shown in red and skipped. Download an Excel template
  - **Issue Book:** find a student (this session) or staff member by name, admission no., mobile or employee code; see the books they hold and their limit; scan / type accession numbers (Enter) or search a title; return date = today + loan days (changeable); going over the limit asks first
  - **Return Book:** scan the accession number; shows issue / due dates, days late and the fine (late days × fine per day), editable with a waiver; condition Good / Damaged / Lost (Lost can add the book price); the member’s other books are listed to return one after another
  - **Issue / Return Register:** every issue and return with filters (out now, overdue, returned, returned late, with fine, lost / damaged, students / staff, class, dates), tiles for out now / overdue / issued and returned today / fines collected, Return button on books still out, CSV / Excel
  - **E-Books:** upload a PDF (up to 50 MB, or the server’s PHP upload limit if lower); the browser reads it with the bundled PDF.js: **the cover is made from page 1** (or any page you choose), the page count is saved, and the PDF’s own title / author fill the form. Choose who can read it (all students & staff, chosen classes, staff only), allow download or read-only, show / hide. Files and covers are stored outside the public folder and served only to the school and to students of the allowed classes
  - **Reader** (staff and families): full-screen PDF reader with page number / jump, previous / next, zoom, fit to width, full screen, keyboard arrows, pages drawn only as you reach them (fine for big books on phones), and it reopens at the page you left
  - **Library Settings:** days a book can be kept, fine per day, books a student / staff member can have at once, accession number prefix
- **Hostel Mgmt** (linked to Fee Management):
  - **Hostel Buildings:** Boys / Girls / Co-ed, warden and mobile; rooms, beds, taken, free, blocked and how full
  - **Rooms & Beds:** rooms by floor with room type, **any number of key numbers** (and who holds each key), and beds (1, 2, 3… or A, B, C…). **Add many rooms** at once (e.g. 101–110, 4 beds and 2 keys each). Tap a free bed to **block** it (with a reason) or open it again. Rooms and buildings with students’ history can’t be deleted, only closed
  - **Allocate Beds:** room-by-room bed map. Tap a free bed → search a student (only boys for a boys’ hostel, girls for a girls’ one) → choose the month hostel fees start → see the hostel fee heads and session total before giving the bed. Tap a taken bed to **shift** the student to any free bed (fees unchanged) or mark them **left**, choosing till which month to keep hostel fees
  - **Hostel fees:** a student with a bed is marked hostel, so fee heads ticked **Hostel students only** are billed from their joining month; after leaving they’re kept till the chosen month and later unpaid months removed (paid months never change). The Hostel switch on the fee bill can’t be turned off while the student has a bed. **Hostel Fees** shows each hostel head’s amount and months per class
  - **Hostel Students:** who is in which building, room and bed with the room’s keys, dates, hostel fee, paid and due; filters for building, class, boys / girls, fee due, and past residents (Left / Shifted); CSV / print
- **Transport Mgmt** (linked to Fee Management):
  - **Transport Fee Head:** create, or rename, the one head transport fees are billed under; shows which months have “Transport collection” on (set in Academic Session)
  - **Areas:** pickup areas with an optional location (paste “lat, lng” or a Google Maps link, or use your current location); map link, students and trips per area
  - **Area Fees:** monthly fee per area per session, with the yearly total; **generate from another session** with a % or ₹ increase; **Update student transport fees** rebuilds every transport student in batches of 300 (paid months never change)
  - **Buses:** registration, bus no., type, seats, driver and helper with mobile, GPS company tracking link, insurance / fitness / permit / PUC dates (expired in red, due within 30 days in amber)
  - **Live location:** every bus has a secret link `/track/{token}`. The driver opens it on their phone and taps **Start sharing**; it sends the location every 15 seconds while the page is open. GPS devices can call `/track/{token}/update?lat=&lng=&speed=`. Copy or WhatsApp the link from the bus card; **New link** stops the old one. **Bus Live Location** shows all buses on a map (OpenStreetMap), refreshing every 20 seconds
  - **Bus Trips:** per session; bus, pickup (to school) or drop (from school), start time, the areas it stops at with stop times; students per trip against seats; copy trips from another session
  - **Assign Students:** every student with Transport Yes/No, area, start and end month, pickup and drop bus (only buses that go to their area), saved as you change them. Tiles for with / without / no area / no start month / bus not set, counts by area. **Bulk** for selected students or everyone matching the filters: set area and months, change end month only, set bus, stop transport. **Stopping** asks “keep fees till which month”; later unpaid months are removed
  - **Student transport page:** settings, concession, month-by-month fee with area and paid status, and **change area from a month** (earlier months keep the old area and fee)
  - **Transport Concession:** ₹ off a month or % off, with a reason; applies to unpaid months straight away
  - **Transport Students:** report with area, months, buses, monthly fee, months billed, areas taken, total, paid and unpaid months and amounts, due today; filters for class, area, bus, status, a month (taking / paid / not paid), payment status, min / max months; totals for everyone matching; CSV / print
  - **Parent panel → Transport:** the child’s area and months, pickup and drop bus with driver / helper (tap to call), the trip’s stops with times and “Your stop”, a live map of the child’s own bus (refreshes every 20 seconds; only their bus is ever shown), and transport fee month by month. The dashboard shows a **Bus** tile with when the bus was last seen
  - **Collect Transport Fee:** transport months only, with their own receipts numbered `SPS/T/2627/00001` (“Transport fee receipt”). The same months also appear in **Fee Management → Collect Fee**, so transport can be paid together with school fees on one receipt. Fee Receipts can filter school fees / transport. Fee due list and the parent panel include transport dues
- **Fee Management:**
  - **Fee Heads:** e.g. Tuition, Admission, Annual, Hostel; tick who pays each one: **Old students**, **New admission students**, **Hostel students only** (an Old-type student is always old; otherwise a student is new only in their first session)
  - **Fee Structure:** a spreadsheet-like grid of fee heads × classes per session (Fill row, Enter moves down, totals per class); **copy from another session**
  - **Fee Months:** for each class, tick which heads are billed in which month (months come from Session months, with their due date, fine and full-collection flag); save for several classes at once. Each tick bills the head's structure amount in that month
  - **Concession Types:** e.g. STAFF KID, SIBLING, FULL; % off each fee head, and whether it also applies in the full-collection month
  - **Update student bills:** rebuilds bills from the setup, 300 students at a time (safe for large schools). Paid months and fees changed for one student are kept
  - **Student Concession:** class-wise list; Concession Yes / No and the type, saved straight away
  - **Collect Fee:** search by name, admission no. or phone. The student's bill shows tiles (year's fee, concession, paid, due today, left), a month-by-month strip (paid / part paid / due / upcoming), and a **pay up to month** screen. **Amount received:** type what the parent is paying (e.g. ₹3,000 of ₹3,800) and the paying column fills itself, oldest month first (the last line gets the part payment, “Pay up to” moves on if the amount covers later months, and the suggested late fine comes out of the same amount). **Or pay till month:** tap a month (each shows what is due in it) to pay everything due up to it in full; the amount box fills in. Per line you can still change the paying amount and a discount; the box then shows their total. The late fine is suggested from Session months and can be edited. Also adjustment, payment mode (Cash, UPI, Cheque, Bank Transfer, Card, DD) with the reference number, date and note
  - **Change this student's fees:** amount, concession and remarks per head, kept when the structure is applied again ("Back to class fee" undoes it); concession and hostel can be switched on the bill page
  - **Receipts:** numbered `SPS/R/2627/00001`, printed on A4 as **parent copy + school copy** with amount in words and the balance left; **cancel** with a reason puts the amount back as due (cancelled receipts stay, marked)
  - **Concession Report:** totals per concession type, and a student list with type, total fee, concession and remarks (CSV / print)
  - **Fee Due List:** its own report: students owing fees up to an “as on” date, split into school fees, transport and hostel, with the months due, total, last payment date and a Collect button; filters for class, section, kind of due and a minimum amount; totals; Copy / Excel / CSV / print
  - **Fee Receipts:** receipts for a date range, collection by payment mode, filters for mode and status
  - **Fee Due List:** View Students with the Fee defaulters filter on
- **Sidebar:** only modules that work are shown; the rest appear as they are built
- **How admissions flow:**
  - **Admission Mgmt → Admission Form** (staff) and the parents’ link save into the **admission applications table** only (pending)
  - the student is added to the school’s student list **only after approval** (Grant admission in Applications)
  - **Student Mgmt → Add Student / Add Sibling** add a student **directly** to the student list, with logins
- **Admission Mgmt → Applications:** admission applications kept apart from students until the school decides
  - **two entry links:** the **parents’ link** `/s/{school}/apply` (public, school-branded, no login; can be closed; copy / WhatsApp share) and the **staff entry link** in the admin panel
  - full form: student, Aadhaar, religion / category / caste (from the school’s masters), languages, transport and area, APL/BPL, previous school and class, class sought and academic year, father and mother (occupation, employer, email, Aadhaar), photo with crop
  - parents get an application number and a private link to see the status and print their form
  - list with Pending / Admitted / Rejected tabs, year and class filters, search and CSV; **edit**, **print the application form** (A4 letterhead with an office-use block), reject / reopen
  - **Grant admission:** choose the academic year (next year too), the class and section granted and whose mobile becomes the parent login. The application becomes a student with logins. If the parent already has a child in the school, the new child is linked as a sibling
- **Admission Mgmt → Admission Form:** the first child of a family creates the **parent login**, with the mobile number as the user ID. Every student gets a login too, with the admission number as the user ID. An admission slip shows both temporary passwords once.
- **Admission Mgmt → Add Sibling:** find the parent by **Aadhaar number** and admit another child. The parent keeps one login and sees all their children.
- **Student Mgmt → All Students:** search, filter by session and class, export to CSV, see the student's page and parents, and set new passwords.
- **Configuration → School Profile:**
  - short and full name, contact number, email, registration year and number, affiliation number, board, code (e.g. UDISE), WhatsApp number, address and tagline
  - "Admission no. starting from", which new admission numbers use
  - the logo, uploaded with a built-in cropper (drag, zoom, rotate); the old logo file is deleted when it's replaced or removed
- **My Profile:**
  - personal info, qualification, designation and department
  - photo (cropped to a circle) and signature (cropped to 3:1); old files are deleted when replaced
  - Aadhaar is kept as the last 4 digits plus a lookup code only
  - a "profile complete" meter
  - password change with show/hide and a strength meter
- **Dashboard:** a “today at school” board (greeting, date, students on roll, birthdays, logins today, quick links, today's attendance % with a present / absent / not-marked bar), then:
  - **Fees:** billed, paid and due till this month, whole-session due, collection rate, received today / this month / this session (carry-forward notes not counted), daily receipts for 30 days, receipts by fee head (today / month / session), monthly billing chart, top defaulters (open their fee page), class-wise table you can sort
  - **Attendance:** any date with a day stepper, chips, class and section table (“only sections not marked”), 14-day trend
  - **Logins today:** last sign-in per user, counts by staff / parents / students / admin, failed sign-in attempts
  - **School calendar:** month grid with holidays, exams, fee due dates, circulars and notices, homework due, staff leave and birthdays; click a day, or see what's coming in the next 30 days
  - Each panel loads separately and is cached for 2 minutes; class-wise fees and the calendar load only when scrolled to; Refresh fetches fresh figures (once a minute). Works in dark mode and on phones.
- **Promotion → Student Promotion:** move students into the next session one section at a time. For each student choose Promote (next class), Detain (same class), Passed out or Left; the target class follows the choice and can be changed. Options:
  - carry unpaid fees forward as one **“Previous Due”** bill line in the new session's first fee month. The old session gets a carry-forward note (`/CF/` number, not a payment, not counted in collections, can't be cancelled from Fee Receipts), so nothing is counted twice; parents see the amount as “moved to next session”
  - make the new session's fee bills now, keep roll numbers when free, keep the fee concession
  - Passed out / Left switch the student's login off
- **Promotion → Promotion History:** every run and every student, filters, Excel; undo a student or a whole run (while the student has no fees paid, attendance or results in the new session); undo brings the unpaid fees back to the old session.
- **Promotion → Staff Promotion:** promotion, increment, transfer or demotion with the date it takes effect, new designation / department / staff type and optional new pay; full history with Excel; the latest change of a person can be undone.
- **School Report → Activity Log**

**Parent / student**
- **Dashboard:** attendance, fees due, latest result, school contact.
- **Attendance:** calendar view.
- **Exams & results.**
- **Fees & payments:** month-wise dues and receipts from the school's fee setup.
- **Profile:** change password.
- A parent switches between their children from the sidebar.
- **Homework & Diary** (assignments, homework, diary notes) and **Circulars & Notices**: real inboxes with unread dots and red unread counts in the menu. Opening the list marks messages “seen”; opening one records when, how many times, and whether the parent or student opened it. Links are clickable and underlined, attachments open in the app, and when the school allows it, families reply with text and up to 5 files until the last date.
- **Timetable:** the child’s class timetable in use, a tab per day (today first, the current period highlighted) with times, teachers and breaks, and a whole-week view; a substitute teacher today or tomorrow is shown on that period.
- **Library & E-Books:** books borrowed now with return dates (late days and fine so far), returned books, and the e-book shelf for the child’s class with covers; tap to read in the app (download only if the school allows it).

### Roles & permissions (staff in the office panel)

- **Configuration → Roles & Permissions** (school admins only):
  - **By designation:** for each designation (TGT, Accountant, Librarian…) give modules – Dashboard, School Calendar, Configuration, Admission, Students, Staff, Promotion, Fee Management, Activity Fees, Transport, Hostel, Attendance (class / bus / hostel), Communication, Library, Staff Chat (manage), Timetable, Misc. Account, Tools Management, Activity Log – each **No access / View / Full**. Everyone with that designation gets them.
  - **By staff member:** per module "As designation / No access / View / Full" (the person's setting wins), with the result shown.
  - **Classes & sections** per person: **All classes**, **their class-teacher & subject-teacher sections** (follows Class Teacher / Subject Teachers automatically), or **chosen classes & sections**.
  - **🔒 View student & parent phone numbers** – a special permission (by designation or person). Without it, numbers show as `•••••••210` in lists, profiles, searches and CSV exports, and editing a student keeps the stored numbers.
- Staff open the panel from **Office panel** on their timetable page. They see only their modules in the menu; "View" pages show a *View only* note and changes are refused by the server; other pages are refused. With a class scope they only get their sections' students (student lists and profiles, attendance marking and reports, fee and activity-fee collection, messages to classes / students, sale buyer search) and see a note saying so.
- **Modules now include** Fee Reports, Exams & Hall Tickets, Marks Entry (own subjects – given automatically to subject / class teachers), Marks Entry (all subjects), Unlock Submitted Marks, Staff Leave Requests, HR & Payroll and Syllabus. Everyone who had Fee Management was given Fee Reports at the same level when it was added (migration 46).
- A page that belongs to more than one module (e.g. Marks Entry: own subjects / all subjects / unlock / exams) opens with any of them, at the best level given. The menu shows a staff member only the pages they can actually open (e.g. Student Mgmt without Admission hides Add Student / Add Sibling).
- Salary-slip password reset, Login Mgmt and Roles & Permissions are school-admin only.
- Login Mgmt and Roles & Permissions stay with school admins. Staff with the Staff module can't change school admins or their own record; only admins (or full Configuration) can change the session for the whole school; a school holiday needs access to all classes.

### Mobile app API (app_elexir_school)
The React Native app (repo **app_elexir_school**) signs in with the same accounts as the website.
- **Sign in**: `POST /api/v1/login` `{school: <slug>, role: student|parent|staff, username, password, device, platform}` → `{token, expires_at, user, school, home: family|staff, children | staff}`. Staff = teachers and the principal / school admin (email). Same throttling and switched-off checks as the website; failed staff sign-ins are logged.
- **Token**: send `Authorization: Bearer <token>`. Only a SHA-256 of it is stored (`api_tokens`); it slides to 90 days from last use; at most 10 devices per user; `POST /api/v1/logout` (`{all:true}` = every device). Changing or resetting a password signs the user out of the app on the other devices; switching a login or the school off stops its tokens at once.
- **Siblings**: a parent sees all their children; a **student now sees their brothers / sisters** too (students sharing a parent) – in the app and on the website's student portal.
- **Family data**: `GET /api/v1/family/home | attendance | results | fees | transport | profile | timetable | activities | library | messages/{homework|notices|messages} | message/{id}`, `POST family/message/{id}/reply`, `POST family/password` – the parent portal pages answer with their data as JSON; `?child=<student id>` picks the child (only own children / siblings).
- **Staff (and any page)**: `POST /api/v1/web-session {to: staff|admin|parent|<path>}` gives a one-time link (60 s, single use) that signs the in-app web view in with a normal web session, so staff use every page with exactly their own permissions. Pages can also be called directly with the bearer token (it signs that request in as the user; CSRF is skipped only for bearer requests).
- Find a school: `GET /api/v1/schools?q=` or `?code=`.
- Push notifications: `POST /api/v1/device` (see App & Push).
- Migration 47 adds `api_tokens` and `api_sso_codes`.

### Super admin: GST on bills
- **Company settings → Receipts → Default GST %** (18 unless changed; 0 = no GST).
- **School → Edit → GST on bills**: company default, own rate for that school, or **Without GST**. Unpaid bills follow (with preview), paid never change.
- **Receipt page** (unpaid): **Without GST bill** and **GST bill / Change GST %** buttons switch that one bill; the amount stays and GST/total change. GST bills print as **Tax Invoice** with GSTIN and CGST + SGST split; without GST prints as **Bill of Supply**. Migration 51.

### Super admin: billing periods
Each school has **Billing periods** (Package & billing card):
- **Full cycles from the start date** (default for new schools): Yearly = 12 months from the exact joining / billing start date, e.g. 24 Dec 2026 → 23 Dec 2027, at the full yearly price; after paid bills it carries on from where they end.
- **Joining / billing start date** can be edited any time; unpaid bills are rebuilt from the new date (preview first), paid bills never change.
- **Follow the academic session**: bills line up with the session; the first bill covers only the months left in the session (pro-rata), e.g. Dec → Mar. Schools that existed before migration 50 keep this.
Changing it re-builds unpaid bills (with preview) like a cycle change.

### Super admin: package changes and unpaid bills
- **Editing a school** (package, billing cycle, student count / basis): the form has **“Update unpaid bills to the new package”** (ticked by default) with a live preview of every unpaid receipt – now → new amount – before saving. Each unpaid receipt keeps its number, period and due date; amount, tax and total follow the new settings. **Paid receipts never change.** If the **billing cycle** changes, unpaid receipts are replaced by receipts of the new cycle from where the paid ones end (e.g. unpaid Jul–Dec half-yearly → six monthly receipts Jul…Dec; unpaid Dec–Feb quarterly → one yearly pro-rata Dec–May), reusing the old receipt numbers first. Untick to apply only from the next receipt.
- **Editing a package price**: tick “Also update unpaid bills of the n school(s) on this package” to re-price their unpaid receipts too.
- **School page → Re-price unpaid** does the same at any time. Re-priced receipts show a **Revised** tag with old → new in its note, and the school history records it (migration 49).

### Student & staff photos
- **Student Mgmt → Student Photos** (pick class & section) and **Staff Mgmt → Staff Photos** (all staff or one department): a card per person showing who still has no photo, with counts.
- Two ways for each photo: **Crop** – choose a file or take one with the phone camera (📷), then move / zoom (slider, mouse wheel or pinch) / rotate it inside a passport frame; or **Direct upload** – the file is used as it is and fitted to the frame automatically (best for ready passport photos; phone photos are turned upright).
- “After saving, go to the next one without a photo” opens the next person straight away, the same way (crop or direct) – quick for a whole class.
- Every photo is saved as a 500 × 600 JPEG (5:6, the ID-card shape); the server re-draws it, so camera details (EXIF, location) are removed and only real JPG / PNG / WebP images are accepted (8 MB max). Replacing or removing a photo deletes the old file. Needs the Students / Staff permission at “full”; class / section scope applies.

### App & Push (Firebase)
- **Configuration → App & Push** (school admin only): upload the Firebase **service-account key** (`.json` from Firebase console → Project settings → Service accounts → Generate new private key) with a step-by-step guide on the page. The file is checked (a `google-services.json` is recognised and refused), the private key is **encrypted** (libsodium; key `secrets.key` in .env, or generated once in `writable/keys/secrets.key` – never committed) and never shown again; the page shows only project id, service account and the last characters of the key id. Check connection, send a test to your own phone, remove / replace the key, choose events.
- **Pushes**: homework & diary / circulars & notices / messages → the students' and parents' app logins of every recipient; leave approved / rejected → the staff member. Sent through FCM HTTP v1 (signed JWT → Google access token, cached 50 min); phones that uninstalled the app are forgotten automatically.
- **Cron**: `* * * * * cd /path/to/erp && php spark push:send` (sends what the page didn't finish, retries, clears after 60 days).
- The app registers its phone with `POST /api/v1/device {fcm_token, platform}`; signing out removes it.
- Migration 48 adds `school_integrations`, `app_devices`, `push_queue`.

### Fee Reports
One menu with every fee report; each has filters (month / up to month, from–to dates, class, section, area, school or bus fees, payment mode), totals, CSV download and an A4 print (landscape when wide), and can be bookmarked (filters stay in the address).
- **Yearly Fee Report** / **Monthly Busfee Report**: student × month of the session – paid, due or billed in each month – with billed, paid, discount and due totals.
- **Monthly Fee Due Report** / **Monthly Bus Report**: students with dues for a month (or up to it), months due, parents’ numbers (masked without the phone permission).
- **Monthly Fee Paid Report**: what was paid against a month’s fees, with the receipt numbers.
- **Fee Report** / **Bus Due Report**: defaulters up to a month with months pending, last payment, optional minimum due.
- **Download Fee Paid Reports** / **Bus Paid Report**: student-wise money received between dates, one column per fee head.
- **Daily Collection Report**, **Print Daily Collection Reports** (grouped by mode with sub-totals and signature lines), **Day Fees Summary** (one line a day, money by mode, cancelled count), **Voucher Report** (receipt-wise with each head), **Cancelled Fees Report**.
- **Fee Due Headwise**, **Fee Paid Headwise** (class × head), **Fee Paid Headwise Report New** (each head: billed, concession, received in dates / in all, discount, still due), **Fee Concession Report** (class × head concession).
- **U-Dise Report**: class-wise enrolment by General / SC / ST / OBC and boys / girls (students without a category are listed as “Not set”).
- Carried-forward dues are never counted as money received. Staff need the **Fee Reports** permission; class / section scope applies.

### Security deposit & refund

- **Fee Heads → “Refundable security deposit”**: the head is charged to **new admissions only** and **only once** (in the first of its fee months), even if several months are ticked. Set its amount in Fee Structure and its month in Fee Months as usual; it is collected with other fees.
- **Fee Management → Security Deposit Refund**: at the top, **as on a date (today by default)**: how many students’ deposits are still to be refunded and the total, split into **left school – refund due now** and **still studying**, plus already settled, total ever paid, billed but not paid, and a **class-wise** table of deposits to refund. Below, every student who paid a deposit – paid, held now, fees due, studying / left, TC. Settle a deposit: part can be **adjusted against fees due** (a fee receipt with mode “Deposit” is made, oldest dues first, up to today), part **deducted** with a reason (book lost, damage…), the rest is **paid back** (cash / bank / cheque / UPI, paid to). A refund voucher (DR/2627/0001…) prints with signatures; a settlement can be cancelled (its fee receipt is cancelled too) unless a TC has been issued.
- **TC**: a Transfer Certificate can’t be issued while any security deposit is still held – the student’s TC form shows the amount and a link to settle it first.

### Exams & hall tickets

- **Exam Management → Add Exam**: exam name and short code (used in the hall ticket number, e.g. `HY26/admission no.`), the classes that take it, and how the hall ticket looks: title, photo, barcode, father’s name, room and maximum marks of each paper, reporting-time note, signature labels (the principal’s signature image from Student ID Card design is used), instructions (one per line). **Hold hall tickets if fees are due** (fees due up to the first paper or up to today, above an amount you choose). **Publish to parents** shows the timetable and the hall ticket in the parent app.
- **Assign Subject & Date**: per class, tick the subjects that have a paper and give date, start / end time, max marks, room and a note. “Fill dates” gives one paper a day from a date (Sundays skipped, optional day gap) with the same times and marks; “Same dates for” copies them to other classes with those subjects. Two papers of a class at the same time are refused. The exam’s first / last date follow the papers.
- **View Exam Timetable**: dates × classes, printable.
- **Hall Tickets**: students of the exam’s classes with hall ticket no., fees due, held / released and printed; print all shown, chosen students, or one; release a held ticket (with a reason) or hold it again. Two tickets to an A4 page; held ones are left out of a print. Every print (office or parent) is logged.
- Parents: Exams & Results shows a published exam’s papers and a **Hall ticket** button (or “on hold” with the amount due).

### Marks entry & report cards
- **Report Card Setup**: mark each exam as a *term exam* (and which term) or a *monthly test*; optional weight %, default max marks, **lock marks** when final, **publish results** to parents. Terms with dates (for attendance) and annual weight (e.g. 50 / 50). Grade scale (CBSE 8-point by default) and co-scholastic grades (A / B / C), pass % per subject, result lines, rank on/off, grade points, three signature labels, “grades only” classes (e.g. pre-primary) and which report cards parents may open.
- **Marks Entry**: exam + class → a grid of students × subjects with the max marks row. Type marks, **AB** (absent, counts 0), **ML** (medical) or **EX** (exempt) – ML / EX are left out of the total. Enter / arrow keys move between cells; marks above the max are refused. **Download sheet** / **Import** (CSV, blank cells keep what is saved), **All marks of class** and **Monthly marks** exports.
- **Who can enter marks**: teachers enter only the subjects assigned to them in Configuration → Subject Teachers (the column shows the subject teacher’s name). Every subject / class teacher gets *Marks Entry (own subjects)* automatically (set it to “none” in Roles & Permissions to stop it); a “Marks entry” link shows in the staff portal. The special permission **Marks Entry (all subjects)** lets chosen staff enter and correct every subject and class. Co-Scholastic & Remarks is open to the class teacher of the class.
- **Final submit**: *Save* keeps marks as a draft; **Final submit** (per subject, or all at once) locks the subject for that exam and class – every student must have marks or AB / ML / EX. After that nobody can change the marks or max marks, and only final-submitted marks go on report cards and to parents. Staff given the special permission **Unlock Submitted Marks** (and the school admin) see every class and can **Unlock** a subject with a reason; the subject teacher can then correct and submit again. Give that staff *Marks Entry (all subjects)* too if they should also type marks. **History** shows who submitted / unlocked and why. Report Cards lists the exam · subject pairs not yet submitted (left out of the cards).
- **Co-Scholastic & Remarks**: per term – co-scholastic grades (fill a whole column at once), class teacher’s remark, height, weight; attendance is taken from daily attendance between the term dates (type a number only to override). “Annual” holds the remark for the annual card.
- **Report Cards**: Term n, Annual (all terms with weights) or Monthly (tick the tests). List with %, grade, rank, result and subjects with missing marks; print all, the ticked ones or one – one A4 page per student with photo, exam-wise marks, totals, %, grade, co-scholastic grades, attendance, height / weight, remark, result and signatures.
- Term total = sum of the term’s exams (e.g. PT 10 + Notebook 5 + Enrichment 5 + Half Yearly 80); when every exam of the term has a weight, marks are scaled to those weights.
- **Parents** see only published exam results, and can open a report card once it is ticked under “Parents can open the report card of”.

### HR & Payroll

Salary months are the school's session months (Fee Management → Fee Months order), April–March by default.

- **Staff attendance** (Attendance Mgmt → Staff Attendance): a day opens with leave already entered shown as Leave, Sundays / holidays off, everyone else Present. Mark Present / Absent / Half day / Leave and save. Marking **Leave** (with the type) adds a one-day leave entry so the balance goes down; marking Present or Absent on a leave day takes that day out of the leave (the entry is shortened or split). **Half day** with a leave type is a half-day leave; without a type it is half a day unpaid. **Month sheet**: every day of the month with totals and an editable **“Unpaid days for salary”** (empty = worked out; a typed number wins for that month).
- **Works without a timetable and for non-teaching staff**: leave, staff attendance, self check-in, leave applications and payroll don’t need a generated timetable. Non-teaching staff (Staff → category Non-Teaching) log in to the same staff portal and see only check-in and My leave; timetable and class diary appear only for staff who have periods.
- **Self check-in** (teacher portal): the school sets the campus point (use the device's location at school, or type it), the radius in metres, the check-in window and “late after”. Teachers tap **Check in** / **Check out** on their home page; the server works out the distance from the phone's location and refuses outside the radius. The office sees check-in time, distance and “late”. No map key is needed (the phone's own location is used; “See on map” is a plain Google Maps link). Phone locations can be faked by determined users – treat it as a convenience, not proof.
- **Leave applied by staff**: every staff member (teaching and non-teaching) applies in their portal (**My leave**: balance, apply with type / from–to dates (duration shown) / half day / reason and a **document** – PDF or photo up to 5 MB, kept privately; each leave type can make it optional, always needed, or needed from n days (Leave types → Edit), their applications with status and the approver’s note; cancel while waiting, or approved leave that hasn’t started). Requests wait in **Leave Requests** (menu badge shows how many; the document opens from the request) for a school admin or anyone given the **Staff Leave Requests** permission – approvers also get a “Leave approvals (n)” link in their staff portal – (“full” = approve / reject; nobody approves their own). The approver sees the balance, periods that will need cover and who else is away, can approve as another type (e.g. Leave Without Pay when the balance is short) and must give a reason to reject. **On approval** the leave counts against the balance, staff attendance is marked Leave (half day for a half-day leave) on its working days, and the teacher appears in Timetable → Leave & Substitutes for cover; cancelling takes all of that back. Leave entered by the office does the same.
- **Leave Management**: leave entries (balance shown while entering; more than the balance needs “Allow beyond balance”; overlapping leave is refused; whole-day leave also shows in Timetable → Leave & Substitutes), balances, **leave master** (days a session per leave type for all staff / a designation / one person), leave types (paid / unpaid), and the **monthly leave rule**: N free leave days a month; with a rule all leave + absent + half days are added up and only the days beyond N are cut (e.g. 1 free day: 1.5 days → half a day cut), and a month with no leave earns one day's salary or a fixed amount (“Leave compensation” on the payslip, changeable in Salary Edit). A designation's rule wins over the all-staff rule; staff without a rule have only unpaid leave and absent days cut.
- **Salary Heads**: earnings / deductions, each fixed, % of basic or % of gross, with “on at most” (PF on ₹15,000) and “only when gross up to” (ESI ₹21,000), cut for unpaid days or not, counts as EPF wages. Defaults: Basic, DA, HRA, Conveyance, Special, PF 12 %, ESI 0.75 %, PT, TDS. **Payroll settings**: pay for a day (÷ days in the month or ÷ 30), Sundays / holidays not counted in leave, voucher prefix, school's salary account and IFSC.
- **Salary Structure**: each person's monthly amounts from a month on (a raise = a new version from that month; history kept), set for several staff at once, with a live gross / deductions / net preview.
- **Loans & Advances**: give a loan or salary advance (amount, months → monthly cut, first salary month); repay in cash, **skip a month**, change the monthly amount, **transfer** what is left to another staff member (new loan for them, this one marked transferred), close (write off), delete if entered by mistake; ledger and coming months for each.
- **Monthly Salary**: make / refresh the month for everyone (drafts follow later changes to structures, leave, attendance, loans); **Salary Edit** per person (unpaid days, any head amount, other earning / deduction with a note, loan amount, leave compensation, remarks; changes are marked and can be undone); **Export to Excel** (CSV) and **Import** the edited sheet back; lock / unlock; remove drafts.
- **Pay Salary**: pay selected (date, Bank / Cash / Cheque / UPI, reference) → voucher numbers (e.g. SAL/2612/0001); loan and advance instalments are recorded as paid back (closed when nothing is left); **Undo** a payment.
- **Salary Report**: register with every head and totals (download), one person's salary through the session, printable **payslips** (two to a page, amount in words, loan and leave balance) and **payment vouchers**.
- **Bank & EPF files**: same bank (with a debit line for the school's account), other banks (NEFT), HDFC bulk upload, BOB within / other banks, and the **EPF ECR** text file (UAN, gross, EPF / EPS / EDLI wages, contributions, NCP days). Staff without account / IFSC / UAN are listed as left out. Bank templates differ between branches – share a sample if yours needs another layout.

### Salary Slip (admin menu)
- The **Salary Slip** item at the bottom of the menu opens its own page (**/admin/hr/salary-slips**), separate from HR and Payroll → Salary Report: choose the month, filter by status / department, see staff, paid days, gross, deductions, net and status with totals, and print one slip, the ticked staff or all shown (two slips to an A4 page). Draft salaries print with a faint “DRAFT” mark.

### My salary slips (staff, second password)
- Staff open their own slips at **/s/{school}/staff/salary-slips** (link “Salary slips” in the staff portal) – only their own, only months the office has locked or paid; drafts never show.
- **Two layers**: signed in to the staff portal, then a separate **salary-slip password**. The first time, they confirm their sign-in password and choose a salary-slip password (must differ from the sign-in password). Every visit asks for it again; it stays open for 10 minutes (with a **Lock** button), 5 wrong tries lock it for 15 minutes.
- Forgot it: the school admin resets it in **Login Mgmt → Staff Logins → Slip password**; the staff member then sets a new one. Every set / unlock / wrong try / view / reset is logged (payslip_access_log). Slip pages are sent with `no-store` so the browser does not keep a copy.

### Syllabus & class diary

- **Syllabus → Syllabus Setup:** pick a class and subject, add a chapter and type its topics in one box – `Roots, Stem, Leaves` or `Roots | Stem | Leaves` or `;` or one per line. The separator is found automatically (or choose comma, |, ;, /, new line or your own), with a live preview of the topics. Optional "finish by" date per chapter. **Add many chapters** at once (one line each: `Fractions: Like fractions, Unlike fractions`), reorder, edit (topics with the same name keep their "taught" record), delete, and **copy** a syllabus from another class, subject or last session.
- **Class diary for teachers:** in the teacher portal (**Class diary**, also a card on their home page) and in the office panel (**My Periods**). It lists the teacher's periods for the day from the applied timetable, **including periods they cover as a substitute that day** (Leave & Substitutes), while their own periods on leave show who covered them. For each period: chapter, topics covered (already-taught topics are marked with the date), what was done, homework, and "chapter finished in this class". Combined periods (PCM / PCB) count for all their sections. Periods can be filled on the day or later, not before; the teacher sees periods from the last 14 days still not filled. Only the teacher taking the period can fill it; staff with **Syllabus & Class Diary – full** can fill or correct any period.
- **Daily Lesson Report:** every period of a date – who took it (substitute shown), filled / not filled / no substitute, chapter, topics and notes – by period, class or teacher, with filters and CSV download.
- **Lesson Calendar:** month view with filled / total periods per day (holidays from the School Calendar), filters by class, section, subject, teacher; tap a day to see and fill the periods. Teachers have their own calendar. Days before the school's first diary entry are not counted as "not filled".
- **Syllabus Progress:** all classes × subjects with % topics covered, chapters finished and chapters late (past "finish by"); per class: every chapter as **Finished** (date), **In progress** (topics x of y, last taught) or **Pending**. The office can mark a chapter finished / not finished.
- Permission: module **Syllabus & Class Diary** (view = reports, full = also setup and filling for others); class / section scope applies. My Periods / Class diary is open to every teacher for their own periods.

### ID cards (students and staff)

- **Student Mgmt → ID Cards** and **Staff Mgmt → Staff ID Cards**.
- **Transport and non-transport students are kept apart.** Students with an active bus seat get a **transport card** in its own colour and label, with a bus strip (bus no., registration, stop, pick-up and drop times) and a bus note on the back. Everyone else gets the regular **student card**. One click prints either group; mixed prints come out as separate groups on separate sheets.
- **Print one card or many:** a **Print** button on each row (a single card), tick several and use **Print selected**, or **Print all shown** after filtering by class, section, transport, printed / not printed, or with / without photo (for staff: designation and department).
- **ID card printer (default):** every card prints on its own card-size page (54 × 86 mm, no margins), front then back – ready for PVC card printers (Evolis, Zebra, HiTi…). On screen the cards show in a grid; click a card (or **Flip all**) to see the back. Set the printer's paper to CR80 / 54 × 86 mm and turn on two-sided printing if it has it.
- **A4 sheets:** the same cards (86 × 54 mm, portrait or landscape) on A4, with optional cut lines. **Fronts, then backs** (9–10 per sheet; the back sheet is mirrored so it lines up on two-sided printing) or **front & back side by side**.
- **Card design** (per school, for students and staff separately): portrait / landscape, colours and labels, which details show, photo shape, validity line, barcode (Code 128 of the admission no. / employee code), back side text, emergency number, signature image and title, with a live preview using your own students.
- Every print is recorded (who, when, how many), so the list shows "printed on…" and you can filter for cards not yet printed. Phone numbers on cards follow the phone-number permission, and staff see only their own classes and sections.

### Activity fees (optional: sports, summer camp, trips…)

- **Activities:** name, type, details for parents, venue, timing, **activity from–to**, **payment from–to** (extend the last date any time – every extension is kept and shown), optional seats limit, "parents can pay online", on / off; **fee for each class** (tick classes, "all classes", "same fee for ticked"). Cards show payment open / opens soon / closed, paid vs. students in those classes, amount collected and online payments to verify.
- **Collect Activity Fee:** find the student (class / section / search), tick the activities they join, a **discount** with reason per activity, mode, reference, date – one receipt for all (`SPS/A/2627/00001`). Activities already paid show **Paid** with the receipt no. and can't be collected again (also blocked on the server). After the last date it can still be collected as "late" with a confirmation.
- **Receipts** are normal fee receipts (type "Activity"): they print as "Activity fee receipt", appear in Fee Receipts (filter "Activity fees only"), the day's collection and the student's fee page; cancelling one lets the activity be paid again.
- **Parents' panel → Activities** (with a count of open, unpaid activities in the menu): details, dates, fee and status. With the school's **UPI ID** set (Activities → "UPI for parents"), parents tap **Pay with a UPI app** (amount filled in), then send the UPI transaction ID / UTR and an optional screenshot. The office checks it in **Activity Payments → Online – to verify** and clicks **Verify** (receipt made, parent sees Paid) or **Reject** with a reason (the parent can pay again). A UTR can be used only once. Without a UPI ID parents see "pay at the school office".
- **Activity Payments:** paid, **not paid** (per activity, with phone numbers and a Collect button), rejected, cancelled; filters by activity, class, section, mode, office / online and dates; totals and CSV.

### Working session: only me or whole school

- Click the session in the top bar (also on phones): pick a session and choose
  - **Only me** – your own working session (e.g. an accountant clearing last year's dues, or the office preparing next year's admissions). Everything you open uses it; other staff are not affected. An orange "only you" badge and a banner show it, with **Back to school session**. It stays until you change it (and goes back automatically if that session is switched off).
  - **Whole school** – changes the school's session (as in Configuration) for everyone who follows it; new admissions go there.
- Every change is in the Activity log. Teachers' and parents' portals always use the school's session.

### Misc. Account (Deposit Item / NON Deposit Item)

- Two separate registers, switched with tabs on every page (the last one used is remembered): **Deposit Item** and **NON Deposit Item** – each with its own items, stock, numbering and reports.
- **Add Item:** name, category, unit, code, HSN, purchase rate, sale rate, GST on sale, low-stock alert; stock, average cost, margin and stock value; item history.
- **Add Opening Stock:** quantity and cost per unit of what you already have (numbered `DO/2627/0001`, `NO/…`).
- **Purchase:** vendor **picked from the vendor list or typed in** (name and phone), bill no., lines with qty, rate and GST, discount, other charges, amount paid and mode, bill file (PDF / photo). Numbered `DP/…`, `NP/…`. Stock goes up; the **weighted average cost** is updated (the bill discount is shared over the lines). Cancel while nothing from it was sold.
- **Sale:** buyer **from the ERP** – search students of the current session by name, admission no. or parent's phone, or staff by name / code – **or typed in** ("Other": name, phone, details). Items with stock shown, sale rate filled in (editable), GST, discount, amount received (part payment allowed), mode and UPI / cheque ref. Printable cash memo / receipt (`DS/2627/0001`, `NS/…`), "Save & new sale", receive the balance later, cancel (items go back into stock).
- **Sales Report:** dates, buyer type, payment mode, dues, cancelled, item; totals for sales, received, due, profit and each payment mode; CSV / print; opens the receipt.
- **Stock Report:** for any dates – opening, received, sold, returns / cancelled, closing, average cost, value at cost and at sale price; low / out-of-stock filters.
- **Profit/Loss Report:** per item – quantity sold, net sales (without GST, after discount), cost of goods sold, profit / loss and margin; totals, purchases in the period and current stock value.

### Sidebar

- The selected menu item is scrolled to the middle of the sidebar on every page; opening a group brings its items into view; a thin scrollbar shows there is more.

### Tools Management (inventory & assets)

- **Buildings & Rooms:** buildings, rooms (one by one or many at once, e.g. `101-110`), room type, floor and the staff member in charge. Mark rooms as a **Primary store** or **Temporary store** (a wing or lab cupboard); each store keeps its own stock.
- **Items:** two kinds –
  - **Consumable** (chalk, markers, paper, sanitiser): counted by quantity and unit, low-stock alert level, usual reorder quantity, optional **expiry tracking** (expiry asked on each purchase; the earliest expiry is issued first)
  - **Asset** (projector, bench, laptop): every unit gets its own tag, e.g. `SPS/PRJ/0001`
  - Category, last purchase price, **restock from** (vendor) and a restock contact note
- **Vendors** with contact, phone (Call / WhatsApp), GSTIN and what was bought from them.
- **Purchases:** vendor, bill no. and date, the store it goes into, lines with qty, rate, GST and (for assets) serial numbers and warranty, discount, other charges, payment status, and the **bill uploaded** as a PDF or photo (private, up to 10 MB). Numbered `PUR/2627/0001`. Printable; can be cancelled only while nothing from it was used.
- **Issue Items:** to a staff member (optionally where it is used) or to a room; consumables from the store you pick (quantity in each store is shown), assets by ticking tags (search, "tick first N").
- **Consumable Stock:** quantity in each store, with staff, consumed, value at the last price; filters by store, category, low stock and expiry; **adjust** (opening stock, damaged, lost, expired…), **move between stores**, stock history; **Restock** box grouping low items by vendor with **Call** and **WhatsApp order** (ready message listing the items and quantities); expired / expiring-in-30-days batches with "remove from stock".
- **Issued Consumables:** issued, returned, consumed, still held. Staff ask to return or mark items used up; the office **accepts a return** (all or part) into a store and the quantity can be issued again; "take back" and "consumed" from the office too.
- **Asset Register:** every tagged unit with status (in store, with staff, in room, in maintenance, scrapped, disposed), filters by status, building, room, category, item, staff and warranty ending; tick several for bulk actions. Each asset has details, repair count and cost, the purchase and bill, and a **timeline** of everything that happened. Actions: issue, place in room, move, **transfer to other staff**, return to store, send for **maintenance** / back (to the same staff or room, with cost), **scrap**, **dispose** (sold, discarded, donated… with the amount), edit. **Add existing assets** the school already owns (straight into a room or a store).
- **Return Requests:** returns and problems raised by staff, to accept, decline or send for maintenance.
- **Maintenance:** what is out for repair, late, back, and the cost this year.
- **Room & Staff Holdings:** pick a room or store to see everything in it (assets, stock kept there with expiry, consumables given to it) or a staff member to see what they hold, filtered by category and type; printable.
- **Inventory Log:** every movement with from/to staff and room, amounts, notes and who did it; filters and CSV.
- **Staff portal → My items** (`/s/{slug}/staff/items`, also a button on the teacher's page): assets and consumables they hold; return, report a problem, mark used up, withdraw a request.

### Staff Chat (school ↔ staff)

- **Staff Connect → Staff Chat Groups:** the school admin makes groups and picks who is in them:
  - **Pick staff** by name (search, filter by designation, "tick shown")
  - **By designation** (e.g. all TGTs, HODs): staff join and leave automatically when their designation changes or their login is switched off; extra people can be added on top
  - **All staff**, including new staff
  - Group admins (can delete anyone's message), "only admins can post" for announcement groups, a colour, archive / un-archive (history kept), delete only when a group has no messages
- **Staff Chat** (admin panel; staff portal `/s/{slug}/staff/chat`, a **Chat** button with an unread count on the teacher's page): WhatsApp-style groups with unread counts, day separators, links, **photos** (big phone photos are made smaller before upload; the server re-encodes them to max 1600 px, which also removes camera and location data) and **PDFs** up to 10 MB, captions, drag & drop and paste. Files are private (`writable/uploads/chat`) and only open for members.
  - **Delete and Undo:** staff delete their own messages, group admins and school admins anyone's. The person who deleted can **Undo** for 10 minutes; others see "This message was deleted". School admins can restore any deleted message.
  - "Seen by…" for each message; members list; school admins see and post in every group
  - New messages arrive every 4 seconds (15 seconds when the tab is in the background)
- **Staff Chat Log:** every message (with its text, photo or PDF – also after it was deleted), every delete, undo and restore, and every group, member and group-admin change, with time, person and IP. Filter by group, person, action and dates; search; CSV; restore a deleted message from here. Kept permanently. (Messages are not repeated in the general Activity log; group changes are.)
- PHP's upload limit must allow the file size: XAMPP's default `upload_max_filesize` is 40M; if yours is 2M, raise `upload_max_filesize` and `post_max_size` in `php.ini` to 12M or more.

### Super admin: extra services and school admin passwords

- **Extra Services** (Platform menu): bill schools for anything beyond the ERP package, such as domain, hosting renewal, SSL, AMC, website or page design, custom work, training, SMS credits.
  - **One-time bill:** any number of lines (service, description, period, qty, rate, GST 0/5/12/18/28%), a discount, a note, a bill date and a pay-by date
  - **Subscription:** one service billed every month, quarter, half-year or year from a first bill date, with an optional end date. Each bill is made on its date (and missed periods are caught up), due 15 days later. Pause / resume (paused time is not billed), end, change the price or dates for future bills, or "bill the next period now"
  - Printable tax invoice with your company details and GSTIN, numbered by financial year (EWT/SV/2627/0001); record payment (mode, UTR), remove payment, cancel with a reason (stays listed, not counted); WhatsApp reminder or thank-you to the school
  - Totals for the financial year, due and overdue, renewals in the next 30 days, filters and CSV; overdue bills show a red count in the menu; each school's page lists its extra-service bills and subscriptions
  - **Service list:** the services you sell with their usual price, GST and whether they repeat; picking one fills the bill line
  - Team roles get the same access as for subscription receipts (change it in Users & Roles → "services"); bills are made by the daily `php spark receipts:generate` cron and on the first super admin page of the day
- **Reset a school admin's password** from the school's page or Users & Roles → School admins: make a strong one or type one. It is shown once with Copy and WhatsApp buttons, can switch the login back on, and is never logged (the log and school history only say it was reset).

## Setup

```bash
git clone https://github.com/elixirwebtechadmin-sudo/erp_elexir_school.git
cd erp_elexir_school
composer install
cp env .env                       # then edit .env, see below
php spark migrate                 # all tables
php spark db:seed DemoSeeder      # sample data (or StarterSeeder for an empty start)
php spark serve                   # http://localhost:8080
```

Minimum `.env`:

```ini
CI_ENVIRONMENT = production          # development while building
app.baseURL = 'http://localhost:8080/'
database.default.hostname = localhost
database.default.database = elexir_erp
database.default.username = root
database.default.password = secret
database.default.DBDriver = MySQLi
aadhaar.key = "a-long-random-secret"  # set once, never change
```

On XAMPP, point `app.baseURL` at the `public` folder, e.g. `http://localhost/erp_elexir_school/public/`, or make `public/` the site's document root.

### Demo logins (after `DemoSeeder`)

| Panel | Where | User ID | Password |
|---|---|---|---|
| Super admin | `/login` | `admin@elexirweb.tech` | `Admin@123` |
| Elexirweb team | `/login` | `aditi@` (accounts), `rohit@` / `neha@` (BDE), `imran@` (telecaller), `kavya@elexirweb.tech` (support) | `Demo@123` |
| School admin | `/s/sunrise-public-school` → Admin | `principal@sps.edu.in` (other schools: `principal@{code}.edu.in`) | `Demo@123` |
| Parent | `/s/sunrise-public-school` → Parent | the mobile number the seeder prints, e.g. `9700000137` | `Parent@123` |
| Student | `/s/sunrise-public-school` → Student | the admission number the seeder prints, e.g. `SPS/2025/0001` | `Student@123` |

The seeder also prints one parent's Aadhaar number, so you can try **Add sibling**. **Change every demo password before going live.**

## Cron jobs

```cron
0 6 * * * cd /var/www/erp_elexir_school && php spark receipts:generate >> writable/logs/receipts.log 2>&1
0 2 * * * cd /var/www/erp_elexir_school && php spark logs:purge
```

Both also run by themselves once a day when someone opens a panel. The cron jobs just make sure they run even on quiet days.

## Sessions per school

- The platform adds sessions (Super admin → Sessions).
- Each school switches the ones it uses on or off, and picks **the session it works in** (`school_sessions.is_active`, `is_current`). The super admin sees each school's current session under Schools and Sessions.
- Admissions, the dashboard and the parent panel use the school's current session.
- A switched-off session is read-only.

## Logins, siblings and Aadhaar

- `users.username` holds the sign-in ID within a school: email for staff, the 10-digit mobile number for parents, and the admission number for students.
- One parent (`guardians`) can be linked to many children (`student_guardians`).
- **The Aadhaar number is never stored in full.** Only a keyed hash (HMAC-SHA256 with `aadhaar.key`) is kept for lookup, plus the last 4 digits for display. Numbers are checked with the Verhoeff checksum.
- The lookup is sent by POST, so the number never appears in addresses or server logs.
- Each school only sees its own parents and students. A parent can only open children linked to their login.

## Staff activity log

- **What's recorded:** every sign-in, failed staff sign-in, sign-out and change by the Elexirweb team and by school admins, with who, what, when, IP and page. The details are the message the user saw.
- **What's never recorded:** passwords, Aadhaar numbers or other form contents. Parents and students are not logged.
- **Where to see it:** Super admin → Activity log (everyone), and School Report → Activity Log (that school's staff).
- **Clean-up:** entries older than **30 days** are deleted automatically (`php spark logs:purge`, plus a daily check).

## Built for lakhs of users

- **Every list is server-side.** Search, filters, sort, paging and CSV export run in the database; the browser only receives one page (`App\Libraries\ServerTable`, used through `EwtUI.DataTable({ server: { url } })`). The school search on the login page also asks the server (top 20 matches).
- **Measured on a small 2-core test machine, with 1,00,000 students in one school:**
  - a page of the student list: 0.12–0.17s
  - search by name or admission number: about 0.3s
  - CSV of all 1 lakh rows: about 1.2s
  - school dashboard: about 0.07s when cached
  - super admin student list across all schools: about 0.03s
- **Indexes** on every filter and sort used. Counts use one table when nothing is searched, and large default lists sort narrow rows first, then load only the page.
- **More than one web server:** store logins in the database (`ci_sessions` table) or Redis, using the settings in `env`. Use Redis for the cache too (`cache.handler = 'redis'`).
- Heavy numbers (super admin "next receipts", school dashboards) are cached for a few minutes. Receipts and log clean-up run once a day.
- Production checklist:
  - `CI_ENVIRONMENT = production`
  - PHP OPcache on
  - MySQL `innodb_buffer_pool_size` sized to your data
  - run PHP-FPM (or Apache mod_php) with enough workers, behind Nginx or Apache, never `php spark serve`

## Conventions

- Any feature that needs an API key or secret (SMS, WhatsApp, payment gateway, maps…) gets a **guide and an entry panel under Configuration** – keys are typed there by the school / super admin, never hard-coded and never committed.

## Security

- CSRF protection on every form.
- Passwords hashed with `password_hash`.
- Sign-in is throttled (10 attempts a minute per IP).
- **Super admin:** each module checks the role's view/create/edit/delete permissions. Roles and status are re-checked every 5 minutes, so deactivated users are signed out.
- **School panels:** the signed-in user must belong to the school in the address. A suspended school or a switched-off login is signed out.
- **CSV exports** escape formula characters so spreadsheets don't run them.

## Billing rules

- Each school is billed through its own 12-month session on its billing cycle: monthly, quarterly, half-yearly or yearly.
- There are pro-rata and adjustment receipts for part cycles, so no month is billed twice or skipped.
- `amount = yearly price × months ÷ 12 × (1 + cycle %)`, plus 18% GST.
- Per-student packages bill the agreed or enrolled count, never below the package minimum.
- Suspended schools are not billed.
- The engine is `app/Libraries/Billing.php`.

## Project layout

```
app/Config/Routes.php              all routes
app/Controllers/Auth.php           super admin sign-in
app/Controllers/SchoolLogin.php    common + per-school sign-in, school search
app/Controllers/SuperAdmin/        super admin panel
app/Controllers/School/            school admin panel (dashboard, configuration, admission, students, activity, profile, coming-soon)
app/Controllers/Family/            parent / student panel
app/Filters/                       SuperAdminAuth, SchoolAuth, ActivityLogFilter
app/Libraries/                     Billing, SchoolService (sessions, admissions, IDs, Aadhaar), ServerTable, ActivityLog
app/Commands/                      receipts:generate, logs:purge
app/Database/Migrations, Seeds/    schema (31+ tables), StarterSeeder, DemoSeeder
app/Views/sa, school/              views
public/assets/                     theme, UI library (notify, confirm, server-side DataTable), panel CSS
```
