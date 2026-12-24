<?php
/**
 * School admin layout: coloured sidebar with the 27-item menu.
 * Expects $school, $me, $session, $base, $title, $page (key of the active item).
 */
$slugify = static fn (string $t) => trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($t)), '-');
$working = [   // menu items that work today → their pages; everything else opens "coming soon"
    'Dashboard'          => '',
    'My Profile'         => 'profile',
    'School Calendar'    => 'calendar',
    'Import Students'    => 'import/students',
    'Import Staff'       => 'import/staff',
    'School Profile'     => 'school-profile',
    'Academic Session'   => 'config#sessions',
    'App & Push'         => 'config/app-push',
    'Student Photos'     => 'students/photos',
    'Staff Photos'       => 'staff/photos',
    'Classes & Sections' => 'config#classes',
    'Subjects'           => 'subjects',
    'Class Teacher'      => 'config/class-teachers',
    'Subject Teachers'   => 'config/subject-teachers',
    'Student Masters'    => 'masters',
    'Add Staff'          => 'staff/new',
    'All Staff'          => 'staff',
    'Disabled Staff'     => 'staff/disabled',
    'Designations'       => 'staff/designations',
    'View Students'      => 'students',
    'Bulk Update'        => 'students/bulk',
    'Caste / Category'   => 'students/caste',
    'House Assign'       => 'students/houses',
    'Admission Form'     => 'applications/new',   // goes to the admission (applications) table first
    'Applications'       => 'applications',
    'Add Sibling'        => 'admission/sibling',
    'Add Student'        => 'admission',
    'Collect Fee'        => 'fees/collect',
    'Fee Heads'          => 'fees/heads',
    'Fee Structure'      => 'fees/structure',
    'Fee Months'         => 'fees/months',
    'Concession Types'   => 'fees/concession-types',
    'Student Concession' => 'fees/concession',
    'Concession Report'  => 'fees/concession-report',
    'Fee Receipts'       => 'fees/receipts',
    'Fee Due List'       => 'fees/due',
    'Mark Class Attendance' => 'attendance/mark?type=class',
    'Daily Attendance'   => 'attendance/report/daily',
    'Monthly Attendance' => 'attendance/report/monthly',
    'Yearly Attendance'  => 'attendance/report/yearly',
    'From–To Attendance' => 'attendance/report/range',
    'Mark Bus Attendance' => 'attendance/mark?type=bus',
    'Bus Daily Report'   => 'attendance/report/daily?type=bus',
    'Bus Monthly Report' => 'attendance/report/monthly?type=bus',
    'Bus Yearly Report'  => 'attendance/report/yearly?type=bus',
    'Bus From–To Report' => 'attendance/report/range?type=bus',
    'Mark Hostel Attendance' => 'attendance/mark?type=hostel',
    'Hostel Daily Report'   => 'attendance/report/daily?type=hostel',
    'Hostel Monthly Report' => 'attendance/report/monthly?type=hostel',
    'Hostel Yearly Report'  => 'attendance/report/yearly?type=hostel',
    'Hostel From–To Report' => 'attendance/report/range?type=hostel',
    'Hostel Buildings'   => 'hostel/buildings',
    'Rooms & Beds'       => 'hostel/rooms',
    'Allocate Beds'      => 'hostel/allocate',
    'Hostel Students'    => 'hostel/students',
    'Hostel Fees'        => 'hostel/fees',
    'Transport Fee Head' => 'transport/fee-head',
    'Areas'              => 'transport/areas',
    'Area Fees'          => 'transport/area-fees',
    'Buses'              => 'transport/buses',
    'Bus Trips'          => 'transport/trips',
    'Bus Live Location'  => 'transport/live',
    'Assign Students'    => 'transport/assign',
    'Transport Concession' => 'transport/concession',
    'Transport Students' => 'transport/report',
    'Collect Transport Fee' => 'transport/collect',
    'Circulars'          => 'comm/list/circular',
    'Notices'            => 'comm/list/notice',
    'Assignments'        => 'comm/list/assignment',
    'Homework'           => 'comm/list/homework',
    'Diary Notes'        => 'comm/list/diary',
    'Period Master'      => 'tt/periods',
    'Subject Availability' => 'tt/availability/subject',
    'Class Availability' => 'tt/availability/class',
    'Teacher Settings'   => 'tt/teachers',
    'Generate Settings'  => 'tt/setup',
    'Generate Timetable' => 'tt/versions',
    'Timetable Editor'   => 'tt/editor',
    'Class Timetable'    => 'tt/view/class',
    'Teacher Timetable'  => 'tt/view/teacher',
    'Full School Timetable' => 'tt/view/school',
    'Leave & Substitutes' => 'tt/substitutes',
    'Combined Periods' => 'tt/groups',
    'Buildings & Rooms'      => 'inv/locations',
    'Items'                  => 'inv/items',
    'Vendors'                => 'inv/vendors',
    'Purchases'              => 'inv/purchases',
    'Issue Items'            => 'inv/issue',
    'Consumable Stock'       => 'inv/stock',
    'Issued Consumables'     => 'inv/issues',
    'Asset Register'         => 'inv/assets',
    'Return Requests'        => 'inv/requests',
    'Maintenance'            => 'inv/maintenance',
    'Room & Staff Holdings'  => 'inv/holdings',
    'Inventory Log'          => 'inv/log',
    'Add Item'             => 'misc/items',
    'Add Opening Stock'    => 'misc/opening',
    'Purchase'             => 'misc/purchase',
    'Sale'                 => 'misc/sale',
    'Sales Report'         => 'misc/sales',
    'Stock Report'         => 'misc/stock',
    'Profit/Loss Report'   => 'misc/profit-loss',
    'Activities'           => 'activities',
    'Collect Activity Fee' => 'activities/collect',
    'Activity Payments'    => 'activities/payments',
    'Roles & Permissions' => 'permissions',
    'Security Deposit Refund' => 'fees/deposits',
    'Leave Requests'    => 'leave-requests',
    'Add Exam'          => 'exams',
    'Assign Subject & Date' => 'exams/schedule',
    'View Exam Timetable' => 'exams/timetable',
    'Hall Tickets'      => 'exams/tickets',
    'Marks Entry'       => 'exams/marks',
    'Yearly Fee Report' => 'fee-reports/yearly',
    'Monthly Fee Due Report' => 'fee-reports/monthly-due',
    'Monthly Fee Paid Report' => 'fee-reports/monthly-paid',
    'Monthly Bus Report' => 'fee-reports/monthly-bus',
    'Fee Report' => 'fee-reports/defaulters',
    'Download Fee Paid Reports' => 'fee-reports/paid-download',
    'Daily Collection Report' => 'fee-reports/daily',
    'Print Daily Collection Reports' => 'fee-reports/daily-print',
    'Day Fees Summary' => 'fee-reports/day-summary',
    'Voucher Report' => 'fee-reports/voucher',
    'Cancelled Fees Report' => 'fee-reports/cancelled',
    'Fee Due Headwise Report' => 'fee-reports/head-due',
    'Fee Paid Headwise Report' => 'fee-reports/head-paid',
    'Fee Paid Headwise Report New' => 'fee-reports/head-paid-new',
    'Fee Concession Report' => 'fee-reports/concession-head',
    'Bus Due Report' => 'fee-reports/bus-due',
    'Bus Paid Report' => 'fee-reports/bus-paid',
    'Monthly Busfee Report' => 'fee-reports/bus-monthly',
    'U-Dise Report' => 'fee-reports/udise',

    'Co-Scholastic & Remarks' => 'exams/co',
    'Report Card Setup' => 'exams/report-setup',
    'Report Cards'      => 'exams/report-cards',
    'Staff Attendance'  => 'attendance/staff',
    'Leave Management'  => 'hr/leave',
    'Salary Heads'      => 'hr/heads',
    'Salary Structure'  => 'hr/structure',
    'Loans & Advances'  => 'hr/loans',
    'Monthly Salary'    => 'hr/salary',
    'Pay Salary'        => 'hr/pay',
    'Salary Report'     => 'hr/report',
    'Bank & EPF Files'  => 'hr/bank',
    'Salary Slip'       => 'hr/salary-slips',
    'My Periods'        => 'my-periods',
    'Syllabus Setup'    => 'syllabus',
    'Syllabus Progress' => 'syllabus/progress',
    'Daily Lesson Report' => 'syllabus/daily',
    'Lesson Calendar'   => 'syllabus/calendar',
    'ID Cards'         => 'idcards/students',
    'Staff ID Cards'   => 'idcards/staff',
    'Staff Chat'       => 'staff-chat',
    'Staff Chat Groups' => 'staff-chat/groups',
    'Staff Chat Log'   => 'staff-chat/log',
    'Student Promotion' => 'promotion',
    'Promotion History' => 'promotion/history',
    'Staff Promotion' => 'staff-promotion',
    'Student Logins'     => 'logins/students',
    'Parent Logins'      => 'logins/parents',
    'Staff Logins'       => 'logins/staff',
    'Books'              => 'library/books',
    'Import Books'       => 'library/import',
    'Issue Book'         => 'library/issue',
    'Return Book'        => 'library/return',
    'Issue / Return Register' => 'library/register',
    'E-Books'            => 'library/ebooks',
    'Library Settings'   => 'library/settings',
    'Activity Log'       => 'activity',
];
$menu = [
    ['Dashboard', 'home'], ['My Profile', 'user'], ['My Periods', 'diary'], ['Leave Requests', 'task'], ['School Calendar', 'cal'],
    ['Configuration', 'gear', ['School Profile', 'Academic Session', 'Classes & Sections', 'Subjects', 'Class Teacher', 'Subject Teachers', 'Student Masters', 'Roles & Permissions', 'App & Push', 'SMS & Email Settings']],
    ['AutoGenerate Timetable', 'magic'],
    ['HR and Payroll', 'wallet', ['Leave Management', 'Salary Heads', 'Salary Structure', 'Loans & Advances', 'Monthly Salary', 'Pay Salary', 'Salary Report', 'Bank & EPF Files']],
    ['Admission Mgmt', 'form', ['Admission Form', 'Applications', 'New Enquiry', 'Admission Test', 'Admission Fee']],
    ['Student Mgmt', 'cap', ['Add Student', 'Add Sibling', 'Import Students', 'View Students', 'Student Photos', 'Bulk Update', 'Caste / Category', 'House Assign', 'ID Cards', 'Transfer Certificate', 'Documents']],
    ['Staff Mgmt', 'team', ['Add Staff', 'Import Staff', 'All Staff', 'Staff Photos', 'Disabled Staff', 'Designations', 'Staff ID Cards']],
    ['Promotion', 'cap', ['Student Promotion', 'Promotion History', 'Staff Promotion']],
    ['Login Mgmt', 'key', ['Student Logins', 'Parent Logins', 'Staff Logins']],
    ['Fee Management', 'rupee', ['Collect Fee', 'Fee Heads', 'Fee Structure', 'Fee Months', 'Concession Types', 'Student Concession', 'Concession Report', 'Fee Receipts', 'Fee Due List', 'Security Deposit Refund', 'Online Payments']],
    ['Activity Fees', 'trophy', ['Activities', 'Collect Activity Fee', 'Activity Payments']],
    ['Transport Mgmt', 'bus', ['Transport Fee Head', 'Areas', 'Area Fees', 'Buses', 'Bus Trips', 'Bus Live Location', 'Assign Students', 'Transport Concession', 'Transport Students', 'Collect Transport Fee']],
    ['Hostel Mgmt', 'bed', ['Hostel Buildings', 'Rooms & Beds', 'Allocate Beds', 'Hostel Students', 'Hostel Fees', 'Visitors']],
    ['Attendance Mgmt', 'check', ['Mark Class Attendance', 'Daily Attendance', 'Monthly Attendance', 'Yearly Attendance', 'From–To Attendance', 'Staff Attendance']],
    ['Bus Attendance', 'busCheck', ['Mark Bus Attendance', 'Bus Daily Report', 'Bus Monthly Report', 'Bus Yearly Report', 'Bus From–To Report']],
    ['Hostel Attendance', 'bed', ['Mark Hostel Attendance', 'Hostel Daily Report', 'Hostel Monthly Report', 'Hostel Yearly Report', 'Hostel From–To Report']],
    ['Communication', 'mega', ['Circulars', 'Notices', 'Assignments', 'Homework', 'Diary Notes', 'Send SMS', 'WhatsApp Message']],
    ['Library Mgmt', 'book', ['Books', 'Import Books', 'Issue Book', 'Return Book', 'Issue / Return Register', 'E-Books', 'Library Settings']],
    ['Exam Management', 'exam', ['Add Exam', 'Assign Subject & Date', 'View Exam Timetable', 'Hall Tickets', 'Marks Entry', 'Co-Scholastic & Remarks', 'Report Card Setup', 'Report Cards']],
    ['Staff Connect', 'chat', ['Staff Chat', 'Staff Chat Groups', 'Staff Chat Log', 'Staff Notices', 'Meetings', 'Staff Circulars']],
    ['Task Management', 'task', ['All Tasks', 'Assign Task', 'My Tasks', 'Task Report']],
    ['Syllabus', 'diary', ['Syllabus Setup', 'Syllabus Progress', 'Daily Lesson Report', 'Lesson Calendar']],
    ['Timetable Setup', 'gear', ['Period Master', 'Subject Availability', 'Class Availability', 'Teacher Settings', 'Combined Periods', 'Generate Settings']],
    ['Timetable', 'clock', ['Generate Timetable', 'Timetable Editor', 'Class Timetable', 'Teacher Timetable', 'Full School Timetable', 'Leave & Substitutes']],
    ['Misc. Account', 'ledger', ['Add Item', 'Add Opening Stock', 'Purchase', 'Sale', 'Sales Report', 'Stock Report', 'Profit/Loss Report']],
    ['Tools Management', 'tool', ['Buildings & Rooms', 'Items', 'Vendors', 'Purchases', 'Issue Items', 'Consumable Stock', 'Issued Consumables', 'Asset Register', 'Return Requests', 'Maintenance', 'Room & Staff Holdings', 'Inventory Log']],
    ['AV ROOM', 'av', ['Room Bookings', 'Equipment', 'Schedule']],
    ['DONATION', 'heart', ['Receive Donation', 'Donors', 'Donation Receipts', 'Donation Report']],
    ['Report', 'chart', ['Student Reports', 'Attendance Reports', 'Staff Reports', 'Custom Report']],
    ['School Report', 'report', ['School Summary', 'Class-wise Strength', 'Results Analysis', 'Annual Report', 'Activity Log']],
    ['Salary Slip', 'slip'],
    ['Fee Reports', 'chart', ['Yearly Fee Report', 'Monthly Fee Due Report', 'Monthly Fee Paid Report', 'Monthly Bus Report', 'Fee Report', 'Download Fee Paid Reports', 'Daily Collection Report', 'Print Daily Collection Reports', 'Day Fees Summary', 'Voucher Report', 'Cancelled Fees Report', 'Fee Due Headwise Report', 'Fee Paid Headwise Report', 'Fee Paid Headwise Report New', 'Fee Concession Report', 'Bus Due Report', 'Bus Paid Report', 'Monthly Busfee Report', 'U-Dise Report']],
];
// only show what works: drop unfinished items and groups left empty
$menu = array_values(array_filter(array_map(static function ($m) use ($working) {
    if (! isset($m[2])) {
        return isset($working[$m[0]]) ? $m : null;
    }
    $m[2] = array_values(array_filter($m[2], static fn ($s) => isset($working[$s])));

    return $m[2] ? $m : null;
}, $menu)));
// staff (not school admins): only the pages they may open (by the page's own path, so an item never shows that would then say "no access")
if (\App\Libraries\Permissions::$current !== null) {
    $menu = array_values(array_filter(array_map(static function ($m) use ($working) {
        if (! isset($m[2])) {
            return \App\Libraries\Permissions::pathAllowed((string) ($working[$m[0]] ?? '')) && ! in_array($m[0], \App\Libraries\Permissions::ADMIN_ONLY, true) ? $m : null;
        }
        if (in_array($m[0], \App\Libraries\Permissions::ADMIN_ONLY, true)) {
            return null;
        }
        $m[2] = array_values(array_filter($m[2], static fn ($s) => ! in_array($s, \App\Libraries\Permissions::ADMIN_ONLY, true) && \App\Libraries\Permissions::pathAllowed((string) ($working[$s] ?? ''))));

        return $m[2] ? $m : null;
    }, $menu)));
}
$isStaffUser = \App\Libraries\Permissions::$current !== null;
$href = static function (string $label) use ($working, $base, $slugify) {
    return isset($working[$label]) ? rtrim($base . '/' . $working[$label], '/') : $base . '/m/' . $slugify($label);
};
$icons = [
    'pin' => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
    'home' => '<path d="M3 10l9-7 9 7v10a2 2 0 0 1-2 2h-4v-7H9v7H5a2 2 0 0 1-2-2z"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'gear' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
    'magic' => '<path d="M11 3l1.9 5.1L18 10l-5.1 1.9L11 17l-1.9-5.1L4 10l5.1-1.9z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>',
    'wallet' => '<path d="M20 12V8H6a2 2 0 0 1 0-4h12v4"/><path d="M4 6v12a2 2 0 0 0 2 2h14v-4"/><path d="M18 12a2 2 0 0 0 0 4h4v-4z"/>',
    'form' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 10h8M8 14h5"/>',
    'cap' => '<path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/>',
    'team' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M17 4a4 4 0 0 1 0 8M22 21a7 7 0 0 0-4-6.3"/>',
    'rupee' => '<path d="M6 3h12M6 8h12M6 3c6 0 6 10 0 10l8 8"/>',
    'bus' => '<rect x="4" y="3" width="16" height="15" rx="3"/><path d="M4 11h16M8 18v3M16 18v3"/><circle cx="8" cy="14.5" r=".5"/><circle cx="16" cy="14.5" r=".5"/>',
    'bed' => '<path d="M2 20V6M2 14h20v6M22 14v-3a3 3 0 0 0-3-3h-8v6"/><circle cx="7" cy="10" r="2"/>',
    'check' => '<path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/>',
    'busCheck' => '<rect x="3" y="3" width="13" height="13" rx="3"/><path d="M3 10h13M7 16v3M12 16v3"/><path d="M15 19l2 2 4-4"/>',
    'mega' => '<path d="M3 11l18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
    'book' => '<path d="M4 19.5V5a2 2 0 0 1 2-2h14v16H6.5A2.5 2.5 0 0 0 4 21.5z"/><path d="M8 7h8M8 11h6"/>',
    'exam' => '<path d="M9 3h6l1 3H8z"/><rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 12l2 2 4-4M8 17h8"/>',
    'chat' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8M8 13h5"/>',
    'task' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M7 12l2 2 4-4M14 16h3"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'ledger' => '<path d="M4 3h13l3 3v15H4z"/><path d="M8 8h8M8 12h8M8 16h4"/>',
    'upload' => '<path d="M12 21V9M7 14l5-5 5 5M4 3h16"/>',
    'download' => '<path d="M12 3v12M7 10l5 5 5-5M4 21h16"/>',
    'diary' => '<path d="M5 3h12a2 2 0 0 1 2 2v16H7a2 2 0 0 1-2-2z"/><path d="M5 17a2 2 0 0 1 2-2h12M9 7h6M9 11h4"/>',
    'trophy' => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M17 5h3v2a4 4 0 0 1-4 4M7 5H4v2a4 4 0 0 0 4 4"/>',
    'tool' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>',
    'av' => '<rect x="2" y="5" width="15" height="12" rx="2"/><path d="M17 9l5-3v10l-5-3M7 21h5"/>',
    'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
    'chart' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
    'report' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 17v-3M12 17v-6M16 17v-4"/>',
    'slip' => '<path d="M5 2v20l2.5-1.5L10 22l2-1.5 2 1.5 2.5-1.5L19 22V2l-2.5 1.5L14 2l-2 1.5L10 2 7.5 3.5z"/><path d="M9 8h6M9 12h6M9 16h3"/>',
    'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
    'menu' => '<path d="M4 7h16M4 12h10M4 17h16"/>',
    'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
    'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
    'trash' => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
    'up' => '<path d="M18 15l-6-6-6 6"/>',
    'down' => '<path d="M6 9l6 6 6-6"/>',
    'key' => '<circle cx="8" cy="15" r="4"/><path d="M10.8 12.2L20 3M17 6l3 3M15 8l2 2"/>',
    'cal' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M8 14h3"/>',
    'print' => '<path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
    'copy' => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
    'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
    'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 6l-10 7L2 6"/>',
    'refresh' => '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>',
    'send' => '<path d="M22 2L11 13M22 2l-7 20-4-9-9-4z"/>',
    'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.7 4H7.3a2 2 0 0 0-1.8 1.1z"/>',
    'clip' => '<path d="M21.4 11.1l-9.2 9.2a6 6 0 0 1-8.5-8.5l9.2-9.2a4 4 0 0 1 5.7 5.7l-9.2 9.2a2 2 0 0 1-2.8-2.8l8.5-8.5"/>',
    'link' => '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
    'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
];
$page ??= '';
$color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($school['brand_color'] ?? '')) ? $school['brand_color'] : '#7A4F00';   // validated hex, safe in CSS
?><!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-name" content="<?= csrf_token() ?>"><meta name="csrf-hash" content="<?= csrf_hash() ?>">
<title><?= esc($title ?? 'Dashboard') ?> · <?= esc($school['name']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/ewt-theme.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/ewt-ui.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/sa.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/school.css') ?>">
<style>:root{--school:<?= $color ?>;--c-amber:#E08600}[data-theme="dark"]{--c-amber:#F2A33A}
#adminNav{padding-bottom:32vh}
.ses-wrap{position:relative}.session-pill{border:0;cursor:pointer;font-family:inherit}.session-pill.own{background:color-mix(in srgb,var(--c-amber) 16%,transparent);color:var(--c-amber)}
.ses-me{font-size:10.5px;font-weight:800;padding:2px 7px;border-radius:99px;background:var(--c-amber);color:#fff}
.ses-s{display:none}
@media(max-width:640px){.session-pill{display:inline-flex!important;padding:0 8px;gap:4px;height:36px}.session-pill .ses-l,.session-pill .ses-me,.session-pill>svg.ico:last-child{display:none}.session-pill .ses-s{display:inline}}
.ses-pop{position:absolute;right:0;top:calc(100% + 8px);z-index:90;width:min(340px,calc(100vw - 24px));background:var(--surface);border:1px solid var(--line);border-radius:16px;box-shadow:0 18px 40px rgba(0,0,0,.18);padding:14px;display:grid;gap:10px}
@media(max-width:640px){.ses-pop{position:fixed;left:12px;right:12px;top:70px;width:auto}}
.ses-pop[hidden]{display:none!important}
.ses-top{display:flex;justify-content:space-between;align-items:center;gap:8px}.ses-x{border:0;background:var(--surface-2);color:var(--ink);width:30px;height:30px;border-radius:9px;cursor:pointer;font-size:15px;line-height:1}
.ses-h{font-size:11.5px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted)}
.ses-list,.ses-scope{display:grid;gap:6px}
.ses-list label,.ses-scope label{display:flex;gap:10px;align-items:flex-start;border:1.5px solid var(--line);border-radius:12px;padding:9px 11px;cursor:pointer;font-size:13.5px;margin:0}
.ses-list label:has(input:checked),.ses-scope label:has(input:checked){border-color:var(--brand,#7a4f00);background:color-mix(in srgb,var(--brand,#7a4f00) 7%,transparent)}
.ses-list input,.ses-scope input{width:16px;height:16px;margin:2px 0 0;flex:0 0 auto;accent-color:var(--brand,#7a4f00)}
.ses-list span{flex:1;font-weight:700}.ses-list small{font-size:11px;font-weight:700;color:var(--c-green)}
.ses-scope small{display:block;color:var(--muted);font-size:12px;font-weight:400;margin-top:2px;line-height:1.35}
.ses-acts{display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap}.ses-cfg{font-size:12px;color:var(--muted);text-align:center}
.ses-note{align-items:center;justify-content:space-between;flex-wrap:wrap;margin-bottom:14px}#sidebar{scrollbar-width:thin;scrollbar-color:rgba(255,255,255,.22) transparent}#sidebar::-webkit-scrollbar{width:6px;display:block}#sidebar::-webkit-scrollbar-thumb{background:rgba(255,255,255,.22);border-radius:6px}
/* tables: a boxed grid so rows and columns are easy to follow (phones keep the card view) */
@media (min-width:761px){
.ewt-dt .ewt-dt-scroll{border:1px solid var(--line);border-radius:14px;background:var(--surface);max-height:none}
.ewt-dt .ewt-dt-table{border-collapse:separate;border-spacing:0}
.ewt-dt .ewt-dt-table th{border-radius:0!important;border-bottom:1.5px solid var(--line);border-right:1px solid var(--line);color:var(--ink);opacity:.85;position:sticky;top:0;z-index:1}
.ewt-dt .ewt-dt-table th>span,.ewt-dt .ewt-dt-table .ewt-dt-sort{padding:10px 12px}
.ewt-dt .ewt-dt-table td{padding:9px 12px;border-bottom:1px solid var(--line);border-right:1px solid var(--line)}
.ewt-dt .ewt-dt-table th:last-child,.ewt-dt .ewt-dt-table td:last-child{border-right:0}
.ewt-dt .ewt-dt-table tbody tr:last-child td{border-bottom:0}
.ewt-dt .ewt-dt-table tbody tr:nth-child(even):not(.ewt-selected){background:color-mix(in srgb,var(--surface-2) 55%,transparent)}
.ewt-dt .ewt-dt-table tbody tr:hover{background:color-mix(in srgb,var(--school) 7%,var(--surface))}
.ewt-dt .ewt-dt-table td.ewt-num,.ewt-dt .ewt-dt-table th.ewt-num{font-variant-numeric:tabular-nums;white-space:nowrap}
}
</style>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('ewt-theme')||'light'}catch(e){}</script>
</head>
<body data-page="<?= esc($page, 'attr') ?>">
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
<?php foreach ($icons as $k => $p): ?><symbol id="sa-<?= $k ?>" viewBox="0 0 24 24"><?= $p ?></symbol><?php endforeach ?>
</defs></svg>
<div class="app">
  <aside class="sidebar" id="sidebar" aria-label="Sidebar">
    <div class="brand">
      <div class="brand-mark school-mark"><?php if ($school['logo_url']): ?><img src="<?= base_url($school['logo_url']) ?>" alt=""><?php else: ?><?= esc($school['code']) ?><?php endif ?></div>
      <div class="brand-name"><?= esc($school['short_name'] ?: $school['name']) ?><small>SCHOOL ADMIN</small></div>
    </div>
    <label class="menu-search"><?= ic('search', 'width:16px;height:16px') ?><input type="search" id="menuSearch" placeholder="Find a menu…" aria-label="Find a menu" autocomplete="off"></label>
    <nav class="nav admin-nav" id="adminNav" aria-label="Main navigation">
      <?php foreach ($menu as $m):
          [$label, $icon] = $m; $subs = $m[2] ?? null; ?>
        <?php if (! $subs): $h = $href($label); $on = ($label === 'Dashboard' && $page === 'dashboard') || ($label === 'My Profile' && $page === 'profile') || ($label === 'My Periods' && $page === 'my-periods') || ($label === 'Leave Requests' && $page === 'leave-requests') || ($label === 'Salary Slip' && $page === 'hr-slips') || ($label === 'School Calendar' && $page === 'calendar'); ?>
          <a href="<?= esc($h, 'attr') ?>" class="nav-item<?= $on ? ' active' : '' ?>" data-title="<?= esc($label, 'attr') ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= ic($icon) ?><span class="nl"><?= esc($label) ?></span><?php if ($label === 'Leave Requests' && ($lrN = (int) db_connect()->table('staff_leaves')->where(['school_id' => $school['id'], 'status' => 'pending'])->countAllResults())): ?><span class="nav-badge" title="Waiting for approval" style="margin-left:auto;min-width:20px;height:20px;border-radius:99px;background:#FFD166;color:#1b1b1b;font-size:11px;font-weight:800;display:inline-grid;place-items:center;padding:0 6px"><?= $lrN > 99 ? '99+' : $lrN ?></span><?php endif ?><?= isset($working[$label]) ? '' : '<span class="soon-dot" title="Coming soon"></span>' ?></a>
        <?php else:
            $activeSub = null;
            $feePages = ['App & Push' => 'app-push', 'Student Photos' => 'student-photos', 'Staff Photos' => 'staff-photos', 'Yearly Fee Report' => 'frp-yearly', 'Monthly Fee Due Report' => 'frp-monthly-due', 'Monthly Fee Paid Report' => 'frp-monthly-paid', 'Monthly Bus Report' => 'frp-monthly-bus', 'Fee Report' => 'frp-defaulters', 'Download Fee Paid Reports' => 'frp-paid-download', 'Daily Collection Report' => 'frp-daily', 'Print Daily Collection Reports' => 'frp-daily-print', 'Day Fees Summary' => 'frp-day-summary', 'Voucher Report' => 'frp-voucher', 'Cancelled Fees Report' => 'frp-cancelled', 'Fee Due Headwise Report' => 'frp-head-due', 'Fee Paid Headwise Report' => 'frp-head-paid', 'Fee Paid Headwise Report New' => 'frp-head-paid-new', 'Fee Concession Report' => 'frp-concession-head', 'Bus Due Report' => 'frp-bus-due', 'Bus Paid Report' => 'frp-bus-paid', 'Monthly Busfee Report' => 'frp-bus-monthly', 'U-Dise Report' => 'frp-udise', 'Marks Entry' => 'marks-entry', 'Co-Scholastic & Remarks' => 'co-marks', 'Report Card Setup' => 'report-setup', 'Report Cards' => 'report-cards', 'Security Deposit Refund' => 'fee-deposits', 'Add Exam' => 'exams', 'Assign Subject & Date' => 'exams-schedule', 'View Exam Timetable' => 'exams-timetable', 'Hall Tickets' => 'exams-tickets', 'Staff Attendance' => 'staff-att', 'Leave Management' => 'hr-leave', 'Salary Heads' => 'hr-heads', 'Salary Structure' => 'hr-structure', 'Loans & Advances' => 'hr-loans', 'Monthly Salary' => 'hr-salary', 'Pay Salary' => 'hr-pay', 'Salary Report' => 'hr-report', 'Bank & EPF Files' => 'hr-bank', 'Syllabus Setup' => 'syl-setup', 'Syllabus Progress' => 'syl-progress', 'Daily Lesson Report' => 'syl-daily', 'Lesson Calendar' => 'syl-calendar', 'ID Cards' => 'idcards-students', 'Staff ID Cards' => 'idcards-staff', 'Roles & Permissions' => 'permissions', 'Activities' => 'act-list', 'Collect Activity Fee' => 'act-collect', 'Activity Payments' => 'act-payments', 'Add Item' => 'misc-items', 'Add Opening Stock' => 'misc-opening', 'Purchase' => 'misc-purchase', 'Sale' => 'misc-sale', 'Sales Report' => 'misc-sales', 'Stock Report' => 'misc-stock', 'Profit/Loss Report' => 'misc-pl', 'Buildings & Rooms' => 'inv-locations', 'Items' => 'inv-items', 'Vendors' => 'inv-vendors', 'Purchases' => 'inv-purchases', 'Issue Items' => 'inv-issue', 'Consumable Stock' => 'inv-stock', 'Issued Consumables' => 'inv-issues', 'Asset Register' => 'inv-assets', 'Return Requests' => 'inv-requests', 'Maintenance' => 'inv-maintenance', 'Room & Staff Holdings' => 'inv-holdings', 'Inventory Log' => 'inv-log', 'Staff Chat' => 'staff-chat', 'Staff Chat Groups' => 'staff-chat-groups', 'Staff Chat Log' => 'staff-chat-log', 'Combined Periods' => 'tt-groups', 'Import Students' => 'imp-students', 'Import Staff' => 'imp-staff', 'Student Promotion' => 'promo-students', 'Promotion History' => 'promo-history', 'Staff Promotion' => 'promo-staff', 'Period Master' => 'tt-periods', 'Subject Availability' => 'tt-subject-avail', 'Class Availability' => 'tt-class-avail', 'Teacher Settings' => 'tt-teachers', 'Generate Settings' => 'tt-setup', 'Generate Timetable' => 'tt-versions', 'Timetable Editor' => 'tt-editor', 'Class Timetable' => 'tt-view-class', 'Teacher Timetable' => 'tt-view-teacher', 'Full School Timetable' => 'tt-view-school', 'Leave & Substitutes' => 'tt-subs', 'Student Logins' => 'login-students', 'Parent Logins' => 'login-parents', 'Staff Logins' => 'login-staff', 'Books' => 'lib-books', 'Import Books' => 'lib-import', 'Issue Book' => 'lib-issue', 'Return Book' => 'lib-return', 'Issue / Return Register' => 'lib-register', 'E-Books' => 'lib-ebooks', 'Library Settings' => 'lib-settings', 'Compose' => 'comm-compose', 'Circulars' => 'comm-circular', 'Notices' => 'comm-notice', 'Assignments' => 'comm-assignment', 'Homework' => 'comm-homework', 'Diary Notes' => 'comm-diary', 'Messages' => 'comm-message', 'Inbox' => 'comm-inbox', 'Trash' => 'comm-trash', 'Fee Due List' => 'fee-due', 'Mark Class Attendance' => 'att-mark-class', 'Daily Attendance' => 'att-daily', 'Monthly Attendance' => 'att-monthly', 'Yearly Attendance' => 'att-yearly', 'From–To Attendance' => 'att-range', 'Mark Bus Attendance' => 'att-mark-bus', 'Bus Daily Report' => 'att-bus-daily', 'Bus Monthly Report' => 'att-bus-monthly', 'Bus Yearly Report' => 'att-bus-yearly', 'Bus From–To Report' => 'att-bus-range', 'Mark Hostel Attendance' => 'att-mark-hostel', 'Hostel Daily Report' => 'att-hostel-daily', 'Hostel Monthly Report' => 'att-hostel-monthly', 'Hostel Yearly Report' => 'att-hostel-yearly', 'Hostel From–To Report' => 'att-hostel-range', 'Hostel Buildings' => 'h-buildings', 'Rooms & Beds' => 'h-rooms', 'Allocate Beds' => 'h-allocate', 'Hostel Students' => 'h-students', 'Hostel Fees' => 'h-fees', 'Transport Fee Head' => 'tr-head', 'Areas' => 'tr-areas', 'Area Fees' => 'tr-fees', 'Buses' => 'tr-buses', 'Bus Trips' => 'tr-trips', 'Bus Live Location' => 'tr-live', 'Assign Students' => 'tr-assign', 'Transport Concession' => 'tr-conc', 'Transport Students' => 'tr-report', 'Collect Transport Fee' => 'tr-collect', 'Class Teacher' => 'class-teachers', 'Subject Teachers' => 'subject-teachers', 'Collect Fee' => 'fee-collect', 'Fee Heads' => 'fee-heads', 'Fee Structure' => 'fee-structure', 'Fee Months' => 'fee-months', 'Concession Types' => 'fee-ctypes', 'Student Concession' => 'fee-cstudents', 'Concession Report' => 'fee-creport', 'Fee Receipts' => 'fee-receipts']; foreach ($subs as $sub) { if (($feePages[$sub] ?? null) === $page) { $activeSub = $sub; } elseif (($sub === 'Academic Session' || $sub === 'Classes & Sections') && $page === 'config') { $activeSub = 'config'; } elseif ($sub === 'Add Student' && $page === 'admission') { $activeSub = $sub; } elseif ($sub === 'Admission Form' && $page === 'appform') { $activeSub = $sub; } elseif ($sub === 'Add Sibling' && $page === 'sibling') { $activeSub = $sub; } elseif ($sub === 'View Students' && $page === 'students') { $activeSub = $sub; } elseif ($sub === 'Bulk Update' && $page === 'bulk') { $activeSub = $sub; } elseif ($sub === 'Caste / Category' && $page === 'castecat') { $activeSub = $sub; } elseif ($sub === 'House Assign' && $page === 'houses') { $activeSub = $sub; } elseif (($sub === 'All Staff' && $page === 'staff') || ($sub === 'Add Staff' && $page === 'staff-add') || ($sub === 'Disabled Staff' && $page === 'staff-off') || ($sub === 'Designations' && $page === 'designations')) { $activeSub = $sub; } elseif ($sub === 'Student Masters' && $page === 'masters') { $activeSub = $sub; } elseif ($sub === 'Applications' && $page === 'applications') { $activeSub = $sub; } elseif ($sub === 'Activity Log' && $page === 'activity') { $activeSub = $sub; } elseif ($sub === 'Subjects' && $page === 'subjects') { $activeSub = $sub; } elseif ($page === 'm-' . $slugify($sub)) { $activeSub = $sub; } }
            $id = 'sub-' . $slugify($label); ?>
          <div class="nav-group<?= $activeSub ? ' open has-active' : '' ?>" data-title="<?= esc($label, 'attr') ?>">
            <button type="button" class="nav-item nav-toggle" data-title="<?= esc($label, 'attr') ?>" aria-expanded="<?= $activeSub ? 'true' : 'false' ?>" aria-controls="<?= $id ?>"><?= ic($icon) ?><span class="nl"><?= esc($label) ?></span><svg class="ico caret" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg></button>
            <div class="nav-sub" id="<?= $id ?>"><div>
              <?php foreach ($subs as $sub): $isOn = $activeSub === $sub || ($activeSub === 'config' && ($sub === 'Academic Session' || $sub === 'Classes & Sections') && false); ?>
                <a href="<?= esc($href($sub), 'attr') ?>" data-parent="<?= esc($label, 'attr') ?>" data-title="<?= esc($sub, 'attr') ?>" class="<?= $isOn ? 'active' : '' ?><?= isset($working[$sub]) ? '' : ' soon' ?>"><?= esc($sub) ?></a>
              <?php endforeach ?>
            </div></div>
          </div>
        <?php endif ?>
      <?php endforeach ?>
      <?php if ($isStaffUser): ?><a href="<?= site_url('s/' . $school['slug'] . '/staff') ?>" class="nav-item" data-title="My timetable"><?= ic('clock') ?><span class="nl">My timetable &amp; chat</span></a><?php endif ?>
      <a href="<?= site_url('s/' . $school['slug'] . '/logout') ?>" class="nav-item nav-logout" id="logoutLink" data-title="Logout"><?= ic('logout') ?><span class="nl">Logout</span></a>
    </nav>
    <p class="menu-empty" id="menuEmpty" hidden>No menu matches your search.</p>
  </aside>
  <div class="overlay" id="overlay"></div>
  <div class="main">
    <header class="topbar">
      <button class="menu-btn" id="menuBtn" aria-label="Open menu" aria-controls="sidebar"><?= ic('menu', 'width:22px;height:22px;stroke-width:2.4') ?></button>
      <div class="crumb"><small><?= esc($school['name']) ?></small><b><?= esc($title ?? '') ?></b></div>
      <div class="top-actions">
        <?php $ownSession ??= false; $activeSessions ??= []; $schoolSession ??= $session; ?>
        <div class="ses-wrap">
          <button type="button" class="session-pill<?= $ownSession ? ' own' : '' ?>" id="sesBtn" aria-haspopup="dialog" aria-expanded="false" aria-controls="sesPop" title="<?= $ownSession ? 'Your own working session (only you). The school is in ' . esc($schoolSession['label'] ?? '', 'attr') : 'Change the working session' ?>"><?= ic('cal', 'width:16px;height:16px') ?><span class="ses-l"><?= $session ? ($ownSession ? '' : 'Session ') . esc($session['label']) : 'No session' ?></span><span class="ses-s"><?= $session ? esc(preg_replace('/^\d{2}(\d{2})\D+\d{2}(\d{2})$/', '$1-$2', $session['label'])) : '—' ?></span><?= $ownSession ? '<span class="ses-me">only you</span>' : '' ?><svg class="ico" viewBox="0 0 24 24" aria-hidden="true" style="width:14px;height:14px"><path d="M6 9l6 6 6-6"/></svg></button>
          <div class="ses-pop" id="sesPop" role="dialog" aria-label="Working session" hidden>
            <div class="ses-top"><b class="ses-h">Working session</b><button type="button" class="ses-x" id="sesX" aria-label="Close">✕</button></div>
            <div class="ses-list"><?php foreach ($activeSessions as $as): ?>
              <label><input type="radio" name="sesPick" value="<?= (int) $as['id'] ?>"<?= (int) $as['id'] === (int) ($session['id'] ?? 0) ? ' checked' : '' ?>><span><?= esc($as['label']) ?></span><?= $as['is_current'] ? '<small>school’s session</small>' : '' ?></label>
            <?php endforeach ?><?php if (! $activeSessions): ?><p class="ses-n">No session is switched on yet.</p><?php endif ?></div>
            <b class="ses-h">Change it for</b>
            <div class="ses-scope">
              <label><input type="radio" name="sesScope" value="own" checked><span><b>Only me</b><small>Your own session – other staff keep working in theirs. Good for old dues or next year’s admissions.</small></span></label>
              <?php if (\App\Libraries\Permissions::levelOf('configuration') === 'full'): ?><label><input type="radio" name="sesScope" value="school"><span><b>Whole school</b><small>Everyone who follows the school’s session moves to it (new admissions go there).</small></span></label><?php endif ?>
            </div>
            <div class="ses-acts"><?php if ($ownSession): ?><button type="button" class="btn btn-ghost" id="sesBack">Back to school session</button><?php endif ?><button type="button" class="btn btn-brand" id="sesSave">Apply</button></div>
            <a class="ses-cfg" href="<?= esc($base . '/config#sessions', 'attr') ?>">Switch sessions on / off in Configuration</a>
          </div>
        </div>
        <button class="icon-btn" id="themeBtn" aria-label="Toggle dark mode"><svg class="ico" aria-hidden="true"><use id="themeIco" href="#sa-moon"/></svg></button>
        <a class="profile" href="<?= esc($base . '/profile', 'attr') ?>"><div class="pic" style="background:<?= $color ?>"><?= esc(initials($me['name'] ?? '')) ?></div><div class="profile-text"><b><?= esc($me['name'] ?? '') ?></b><small><?= esc($me['role_name'] ?? '') ?></small></div></a>
      </div>
    </header>
    <main class="content">
      <?php if ($isStaffUser):
          $modNow = \App\Libraries\Permissions::moduleFor(trim((string) substr(trim(service('request')->getUri()->getPath(), '/'), strlen('s/' . $school['slug'] . '/admin')), '/'), true);
          if ($modNow && $modNow !== '*' && \App\Libraries\Permissions::levelOf($modNow) === 'view'): ?>
        <div class="note blue" style="margin-bottom:14px"><span><b>View only.</b> You can see <?= esc(\App\Libraries\Permissions::MODULES[$modNow][0]) ?> but not change anything here. Ask the school admin if you need more.</span></div>
      <?php endif; if (\App\Libraries\Permissions::$sections !== null): ?>
        <div class="note blue" style="margin-bottom:14px;padding:8px 14px"><span>You see only your classes / sections<?= \App\Libraries\Permissions::$sections ? '' : ' – none are given to you yet' ?>.</span></div>
      <?php endif; endif ?>
      <?php if ($ownSession ?? false): ?>
        <div class="note orange ses-note"><span><b>You are working in <?= esc($session['label']) ?></b> – only for you. The school is working in <?= esc($schoolSession['label'] ?? '—') ?>; other staff are not affected.</span><button type="button" class="btn btn-ghost" id="sesBack2">Back to <?= esc($schoolSession['label'] ?? 'school session') ?></button></div>
      <?php endif ?>
      <?php if (! $session && $page !== 'config'): ?>
        <div class="note orange"><span><b>No session is switched on.</b> Switch one on in <a class="link" href="<?= esc($base . '/config#sessions', 'attr') ?>">Configuration → Academic Session</a> to start admissions.</span></div>
      <?php endif ?>
      <?= $this->renderSection('content') ?>
      <?= view('school/_company_footer') ?>
    </main>
  </div>
</div>
<?= $this->renderSection('modals') ?>
<script src="<?= base_url('assets/ewt-ui.js') ?>"></script>
<script>
(function () {
  var body = document.body, root = document.documentElement, U = window.EwtUI;
  function setTheme(t) { root.dataset.theme = t; document.getElementById('themeIco').setAttribute('href', t === 'dark' ? '#sa-sun' : '#sa-moon'); try { localStorage.setItem('ewt-theme', t); } catch (e) {} }
  setTheme(root.dataset.theme || 'light');
  var mq = matchMedia('(max-width:1024px)');
  document.getElementById('menuBtn').onclick = function () { body.classList.toggle(mq.matches ? 'nav-open' : 'nav-collapsed'); };
  document.getElementById('overlay').onclick = function () { body.classList.remove('nav-open'); };
  document.getElementById('themeBtn').onclick = function () { setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark'); };
  // menu accordion
  document.querySelectorAll('.nav-toggle').forEach(function (b) {
    b.onclick = function () { var g = b.parentNode, open = !g.classList.contains('open');
      document.querySelectorAll('.nav-group.open').forEach(function (x) { if (x !== g) { x.classList.remove('open'); x.querySelector('.nav-toggle').setAttribute('aria-expanded', 'false'); } });
      g.classList.toggle('open', open); b.setAttribute('aria-expanded', open); };
  });
  // keep the selected menu item in the middle of the sidebar (no scrolling down to find it)
  var side = document.getElementById('sidebar');
  function centerInSide(el, smooth) {
    if (!el || !side || side.scrollHeight <= side.clientHeight) return;
    var r = el.getBoundingClientRect(), s = side.getBoundingClientRect();
    var top = side.scrollTop + (r.top - s.top) - (side.clientHeight - Math.min(r.height, side.clientHeight * .8)) / 2;
    if (smooth && side.scrollTo) side.scrollTo({ top: Math.max(0, top), behavior: 'smooth' }); else side.scrollTop = Math.max(0, top);
  }
  function centerActive(smooth) { centerInSide(document.querySelector('#adminNav .nav-sub a.active') || document.querySelector('#adminNav .nav-item.active') || document.querySelector('#adminNav .nav-group.has-active'), smooth); }
  centerActive(false);
  window.addEventListener('load', function () { centerActive(false); });
  // opening a group: bring it (with its items) into view once it has expanded
  document.querySelectorAll('.nav-toggle').forEach(function (b) {
    b.addEventListener('click', function () { var g = b.parentNode; if (g.classList.contains('open')) setTimeout(function () { centerInSide(g, true); }, 280); });
  });
  document.getElementById('menuBtn').addEventListener('click', function () { setTimeout(function () { centerActive(false); }, 50); });
  // Misc. Account: open its pages in the register (Deposit / NON Deposit) last used
  try { var mb = localStorage.getItem('ewt-misc-book'); if (mb === 'deposit' || mb === 'non_deposit') document.querySelectorAll('#adminNav a[href*="/admin/misc/"]').forEach(function (a) { if (a.href.indexOf('book=') < 0) a.href += (a.href.indexOf('?') > -1 ? '&' : '?') + 'book=' + mb; }); } catch (e) {}
  // working session: only me / whole school
  (function () {
    var btn = document.getElementById('sesBtn'), pop = document.getElementById('sesPop'); if (!btn) return;
    var url = <?= json_encode($base . '/my-session') ?>;
    function show(on) { pop.hidden = !on; btn.setAttribute('aria-expanded', on ? 'true' : 'false'); if (on) { var f = pop.querySelector('input:checked'); if (f) f.focus(); } }
    btn.onclick = function (e) { e.stopPropagation(); show(pop.hidden); };
    document.getElementById('sesX').onclick = function () { show(false); btn.focus(); };
    document.addEventListener('click', function (e) { if (!pop.hidden && !e.target.closest('.ses-wrap')) show(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !pop.hidden) { show(false); btn.focus(); } });
    function send(d) {
      return ewtPost(url, d).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); setTimeout(function () { location.reload(); }, 700); }).catch(function () { U.notify.error('Could not change the session.'); });
    }
    function apply() {
      var s = pop.querySelector('input[name=sesPick]:checked'), sc = pop.querySelector('input[name=sesScope]:checked').value; if (!s) return;
      if (sc === 'school') {
        U.confirm({ title: 'Change the session for the whole school?', text: 'Everyone who follows the school’s session will work in the new one, and new admissions go there. Staff who chose their own session stay in theirs.', confirmText: 'Change for everyone' })
          .then(function (ok) { if (ok) send({ session_id: s.value, scope: 'school' }); });
      } else send({ session_id: s.value, scope: 'own' });
    }
    document.getElementById('sesSave').onclick = apply;
    ['sesBack', 'sesBack2'].forEach(function (id) { var b = document.getElementById(id); if (b) b.onclick = function () { send({ scope: 'reset' }); }; });
  })();
  // menu search
  var ms = document.getElementById('menuSearch');
  ms.addEventListener('input', function () {
    var q = ms.value.trim().toLowerCase(), any = false;
    document.querySelectorAll('#adminNav > .nav-item, #adminNav > .nav-group').forEach(function (el) {
      if (el.classList.contains('nav-group')) {
        var gHit = el.dataset.title.toLowerCase().indexOf(q) > -1, subHit = false;
        el.querySelectorAll('.nav-sub a').forEach(function (a) { var h = !q || gHit || a.dataset.title.toLowerCase().indexOf(q) > -1; a.hidden = !h; subHit = subHit || (q && a.dataset.title.toLowerCase().indexOf(q) > -1); });
        var show = !q || gHit || subHit; el.hidden = !show; any = any || show;
        if (q) el.classList.toggle('open', subHit && !gHit);
      } else { var show2 = !q || el.dataset.title.toLowerCase().indexOf(q) > -1; el.hidden = !show2; any = any || show2; }
    });
    document.getElementById('menuEmpty').hidden = any;
  });
  // the active Configuration sub-item follows the tab in the address (#sessions / #classes)
  function markCfg() { if (body.dataset.page !== 'config') return; var h = location.hash === '#classes' ? 'Classes & Sections' : 'Academic Session';
    document.querySelectorAll('.nav-sub a').forEach(function (a) { if (a.dataset.parent === 'Configuration') a.classList.toggle('active', a.dataset.title === h); }); }
  markCfg(); window.addEventListener('hashchange', markCfg);
  // modals
  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-open]'); if (o) { e.preventDefault(); openModal(o.dataset.open); }
    if (e.target.closest('[data-close]') || (e.target.classList && e.target.classList.contains('modal'))) { var m = e.target.closest('.modal'); if (m) m.classList.remove('open'); }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { body.classList.remove('nav-open'); document.querySelectorAll('.modal.open').forEach(function (m) { m.classList.remove('open'); }); } });
  // POST from page scripts: adds the CSRF token and keeps it fresh (it changes after every POST)
  window.csrfField = function () { var n = document.querySelector('meta[name=csrf-name]'), h = document.querySelector('meta[name=csrf-hash]'); return n && h ? [n.content, h.content] : null; };
  window.csrfUpdate = function (j) { if (j && j.csrf) { var h = document.querySelector('meta[name=csrf-hash]'); if (h) h.content = j.csrf; document.querySelectorAll('input[name="' + (csrfField() || [''])[0] + '"]').forEach(function (i) { i.value = j.csrf; }); } return j; };
  window.ewtPost = function (url, data) {
    var fd = data instanceof FormData ? data : new FormData(), c = csrfField();
    if (!(data instanceof FormData)) Object.keys(data || {}).forEach(function (k) { [].concat(data[k]).forEach(function (v) { fd.append(k, v == null ? '' : v); }); });
    if (c) fd.set(c[0], c[1]);
    return fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(csrfUpdate);
  };
  window.openModal = function (id) { var m = document.getElementById(id); if (!m) return; m.classList.add('open'); var f = m.querySelector('input:not([type=hidden]),select'); if (f) setTimeout(function () { f.focus(); }, 60); };
  // forms with data-confirm ask first
  document.addEventListener('submit', function (e) {
    var f = e.target; if (!f.dataset.confirm || f.dataset.confirmed) return; e.preventDefault();
    U.confirm({ title: f.dataset.confirmTitle || 'Are you sure?', text: f.dataset.confirm, danger: f.hasAttribute('data-danger'), confirmText: f.dataset.confirmText || 'Yes, continue' })
      .then(function (ok) { if (ok) { f.dataset.confirmed = '1'; if (f.requestSubmit) f.requestSubmit(); else f.submit(); } });
  }, true);
  document.getElementById('logoutLink').addEventListener('click', function (e) { e.preventDefault(); var h = this.href; U.confirm({ title: 'Log out?', text: 'You will need to sign in again.', confirmText: 'Log out' }).then(function (ok) { if (ok) location.href = h; }); });
  <?php foreach (['success', 'error', 'warning', 'info'] as $t): if (session()->getFlashdata($t)): ?>
  U.notify.<?= $t ?>(<?= json_encode(session()->getFlashdata($t)) ?>, { duration: 6000 });
  <?php endif; endforeach ?>
  <?php if (session('errors')): ?>U.notify.error(<?= json_encode(implode(' ', (array) session('errors'))) ?>, { title: 'Please check the form', duration: 8000 });<?php endif ?>
})();
window.SAI = { ic: function (n, st) { return '<svg class="ico" aria-hidden="true"' + (st ? ' style="' + st + '"' : '') + '><use href="#sa-' + n + '"/></svg>'; } };
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
