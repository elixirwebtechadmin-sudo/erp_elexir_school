<?php

namespace App\Libraries;

/**
 * Staff activity log: the Elexirweb team (super admin panel) and school staff (school admin panel).
 * Parents and students are not logged. Entries are kept for 30 days.
 * Form contents (passwords, Aadhaar…) are never stored, only what was done.
 */
class ActivityLog
{
    public const KEEP_DAYS = 30;

    /** Labels for changes, by request path (first match wins) */
    private const ACTIONS = [
        '#/schools$#'                    => 'School added',
        '#/schools/\d+/status$#'         => 'School status changed',
        '#/schools/\d+/modules$#'        => 'Module pages changed',
        '#/schools/\d+/generate$#'       => 'Receipts created',
        '#/schools/\d+$#'                => 'School edited',
        '#/sessions$#'                   => 'Session added',
        '#/sessions/\d+/current$#'       => 'Current session changed',
        '#/sessions/\d+/delete$#'        => 'Session deleted',
        '#/schools/\d+/admins/\d+/password$#' => 'School admin password reset',
        '#/services/bills/\d+/pay$#'     => 'Service bill paid',
        '#/services/bills/\d+/unpay$#'   => 'Service bill payment removed',
        '#/services/bills/\d+/cancel$#'  => 'Service bill cancelled',
        '#/services/subscriptions/\d+/[\w-]+$#' => 'Service subscription changed',
        '#/services/items$#'             => 'Service list changed',
        '#/super-admin/services$#'       => 'Service bill / subscription created',
        '#/receipts/generate$#'          => 'Receipts created',
        '#/receipts/pay-bulk$#'          => 'Receipts paid',
        '#/receipts/\d+/pay$#'           => 'Receipt paid',
        '#/receipts/\d+/unpay$#'         => 'Payment removed',
        '#/packages/\d+/toggle$#'        => 'Package shown/hidden',
        '#/packages(/\d+)?$#'            => 'Package saved',
        '#/leads/\d+/stage$#'            => 'Lead stage changed',
        '#/leads/\d+/note$#'             => 'Lead note added',
        '#/leads/\d+/delete$#'           => 'Lead deleted',
        '#/leads(/\d+)?$#'               => 'Lead saved',
        '#/modules/mode$#'               => 'Module page changed',
        '#/modules/\d+/delete$#'         => 'Module type deleted',
        '#/modules$#'                    => 'Module type added',
        '#/users/roles/\d+$#'            => 'Role permissions changed',
        '#/users/\d+/status$#'           => 'User activated/deactivated',
        '#/users(/\d+)?$#'               => 'Team member saved',
        '#/super-admin/settings$#'       => 'Company settings changed',
        '#/admin/tt/periods#'            => 'Period master saved',
        '#/admin/tt/availability/\w+#'   => 'Timetable availability saved',
        '#/admin/tt/teachers#'           => 'Teacher timetable settings saved',
        '#/admin/tt/setup#'              => 'Timetable setup saved',
        '#/admin/tt/generate#'           => 'Timetable generated',
        '#/admin/tt/versions/\d+/apply#' => 'Timetable applied',
        '#/admin/tt/versions/\d+/copy#'  => 'Timetable copied',
        '#/admin/tt/versions/\d+/rename#' => 'Timetable renamed',
        '#/admin/tt/versions/\d+/delete#' => 'Timetable deleted',
        '#/admin/tt/editor/\d+#'         => 'Timetable edited',
        '#/admin/tt/leave/\d+/delete#'   => 'Staff leave removed',
        '#/admin/tt/leave#'              => 'Staff leave saved',
        '#/admin/tt/substitute#'         => 'Substitute assigned',
        '#/idcards/(students|staff)/printed$#' => 'ID cards printed',
        '#/fees/deposits/\d+/settle$#' => 'Security deposit settled / refunded',
        '#/fees/deposits/refund/\d+/cancel$#' => 'Security deposit settlement cancelled',
        '#/leave-requests/\d+/approve$#' => 'Staff leave approved',
        '#/leave-requests/\d+/reject$#' => 'Staff leave rejected',
        '#/staff/leave/apply$#' => 'Leave applied (staff portal)',
        '#/staff/leave/\d+/cancel$#' => 'Leave application cancelled (staff portal)',
        '#/exams/marks/(save|import)$#' => 'Exam marks entered',
        '#/exams/marks/submit$#' => 'Marks final submitted',
        '#/logins-staff/slip-reset$#' => 'Salary-slip password reset',
        '#/config/app-push/upload$#' => 'Firebase key uploaded',
        '#/students/photos/\d+$#' => 'Student photo uploaded',
        '#/students/photos/\d+/remove$#' => 'Student photo removed',
        '#/staff/photos/\d+$#' => 'Staff photo uploaded',
        '#/staff/photos/\d+/remove$#' => 'Staff photo removed',
        '#/config/app-push/remove$#' => 'Firebase key removed',
        '#/config/app-push/settings$#' => 'Push settings changed',
        '#/exams/marks/unlock$#' => 'Submitted marks unlocked',
        '#/exams/co/save$#' => 'Co-scholastic grades / remarks saved',
        '#/exams/report-setup/(settings|exam|scale)$#' => 'Report card setup changed',
        '#/exams/save$#' => 'Exam saved',
        '#/exams/\d+/delete$#' => 'Exam deleted',
        '#/exams/schedule/save$#' => 'Exam papers (subject / date) saved',
        '#/exams/tickets/release$#' => 'Hall ticket released / held',
        '#/exams/tickets/printed$#' => 'Hall tickets printed',
        '#/attendance/staff/save$#' => 'Staff attendance marked',
        '#/attendance/staff/unpaid$#' => 'Unpaid days for salary set',
        '#/attendance/staff/settings$#' => 'Self attendance settings changed',
        '#/staff/attendance/check$#' => 'Staff self check-in / check-out',
        '#/hr/leave/rule#' => 'Monthly leave rule changed',
        '#/hr/leave/save$#' => 'Staff leave entered',
        '#/hr/leave/\d+/cancel$#' => 'Staff leave cancelled',
        '#/hr/leave/(type|quota)$#' => 'Leave types / leave master changed',
        '#/hr/(heads/save|heads/move|settings)$#' => 'Salary heads / payroll settings changed',
        '#/hr/structure/save$#' => 'Salary structure saved',
        '#/hr/structure/delete$#' => 'Salary structure removed',
        '#/hr/loans/save$#' => 'Loan / advance given',
        '#/hr/loans/\d+/repay$#' => 'Loan repaid',
        '#/hr/loans/\d+/(hold|emi)$#' => 'Loan deduction changed',
        '#/hr/loans/\d+/transfer$#' => 'Loan transferred',
        '#/hr/loans/\d+/(close|delete)$#' => 'Loan closed / deleted',
        '#/hr/salary/generate$#' => 'Monthly salary generated',
        '#/hr/salary/\d+/edit$#' => 'Salary edited',
        '#/hr/salary/import$#' => 'Salary sheet imported',
        '#/hr/salary/(lock|remove)$#' => 'Salaries locked / unlocked / removed',
        '#/hr/pay$#' => 'Salary paid',
        '#/hr/pay/\d+/undo$#' => 'Salary payment undone',
        '#/syllabus/(save|bulk|copy)$#' => 'Syllabus chapters saved',
        '#/syllabus/delete$#' => 'Syllabus chapter deleted',
        '#/syllabus/progress/mark$#' => 'Chapter status changed',
        '#/my-periods/save$#' => 'Class diary filled',
        '#/my-periods/delete$#' => 'Class diary entry cleared',
        '#/idcards/design/(student|staff)$#' => 'ID card design saved',
        '#/admin/permissions/designation$#' => 'Designation permissions changed',
        '#/admin/permissions/staff/\d+$#' => 'Staff permissions changed',
        '#/admin/activities/upi$#'       => 'Activity UPI ID saved',
        '#/admin/activities/\d+/extend$#' => 'Activity payment date extended',
        '#/admin/activities/\d+/delete$#' => 'Activity deleted',
        '#/admin/activities$#'           => 'Activity saved',
        '#/admin/activities/collect/\d+$#' => 'Activity fee collected',
        '#/activities/payments/\d+/verify$#' => 'Parent activity payment verified',
        '#/activities/payments/\d+/reject$#' => 'Parent activity payment rejected',
        '#/admin/my-session$#'           => 'Working session changed',
        '#/misc/items/\d+/delete$#'     => 'Misc item deleted',
        '#/misc/items$#'                 => 'Misc item saved',
        '#/misc/purchase/\d+/cancel$#'  => 'Misc purchase / opening stock cancelled',
        '#/misc/purchase$#'              => 'Misc purchase / opening stock saved',
        '#/misc/sale/\d+/collect$#'     => 'Misc sale payment received',
        '#/misc/sale/\d+/cancel$#'      => 'Misc sale cancelled',
        '#/misc/sale$#'                  => 'Misc sale',
        '#/inv/buildings/\d+/delete$#'  => 'Building deleted',
        '#/inv/buildings$#'              => 'Building saved',
        '#/inv/rooms/bulk$#'             => 'Rooms added',
        '#/inv/rooms/\d+/delete$#'      => 'Room deleted',
        '#/inv/rooms$#'                  => 'Room saved',
        '#/inv/items/\d+/delete$#'      => 'Inventory item deleted',
        '#/inv/items$#'                  => 'Inventory item saved',
        '#/inv/vendors/\d+/delete$#'    => 'Vendor deleted',
        '#/inv/vendors$#'                => 'Vendor saved',
        '#/inv/purchases/\d+/cancel$#'  => 'Purchase cancelled',
        '#/inv/purchases$#'              => 'Purchase saved (stock in)',
        '#/inv/issue$#'                  => 'Items issued',
        '#/inv/stock/adjust$#'           => 'Stock adjusted',
        '#/inv/stock/transfer$#'         => 'Stock moved between stores',
        '#/inv/issues/\d+/act$#'        => 'Issued consumable updated',
        '#/inv/assets/act$#'             => 'Asset updated',
        '#/inv/assets/add$#'             => 'Existing assets added',
        '#/staff/items/#'                => 'My items: request / consumed',
        '#/staff-chat/groups/\d+/archive$#' => 'Staff chat group archived / un-archived',
        '#/staff-chat/groups/\d+/delete$#' => 'Staff chat group deleted',
        '#/staff-chat/groups$#'          => 'Staff chat group saved',
        '#/admin/tt/groups/\d+/delete$#' => 'Combined period deleted',
        '#/admin/tt/groups/\d+/choices$#' => 'Students’ subject choices saved',
        '#/admin/tt/groups$#'            => 'Combined period saved',
        '#/admin/import/students/run$#'  => 'Students imported from Excel',
        '#/admin/import/staff/run$#'     => 'Staff imported from Excel',
        '#/admin/calendar/save$#'        => 'Calendar event saved',
        '#/admin/calendar/delete$#'      => 'Calendar events deleted',
        '#/admin/calendar/import$#'      => 'Calendar imported from Excel',
        '#/admin/promotion/undo$#'       => 'Promotion undone',
        '#/admin/promotion$#'            => 'Students promoted',
        '#/admin/staff-promotion/save$#' => 'Staff promoted',
        '#/admin/staff-promotion/undo/#' => 'Staff promotion undone',
        '#/admin/logins/students/reset#' => 'Student login password reset',
        '#/admin/logins/parents/reset#'  => 'Parent login password reset',
        '#/admin/logins/staff/reset#'    => 'Staff login password reset',
        '#/admin/logins/\w+/status#'     => 'Login switched on / off',
        '#/admin/logins-staff/username#' => 'Staff user ID changed',
        '#/admin/library/books/\d+/delete#' => 'Library book deleted',
        '#/admin/library/books/\d+/copies#' => 'Library copies added',
        '#/admin/library/copies/\d+#'   => 'Library copy status changed / deleted',
        '#/admin/library/books#'         => 'Library book saved',
        '#/admin/library/import#'        => 'Library books imported',
        '#/admin/library/settings#'      => 'Library settings changed',
        '#/admin/library/issue#'         => 'Library books issued',
        '#/admin/library/return#'        => 'Library book returned',
        '#/admin/library/ebooks/\d+/delete#' => 'E-book deleted',
        '#/admin/library/ebooks#'        => 'E-book saved',
        '#/admin/comm/send#'             => 'Message / circular sent',
        '#/admin/comm/bulk#'             => 'Messages trashed / restored / deleted',
        '#/parent/message/\d+/reply#'    => 'Family replied to a school message',
        '#/admin/attendance/holiday#'    => 'Whole-school holiday marked / removed',
        '#/admin/attendance/mark#'       => 'Attendance marked',
        '#/admin/hostel/buildings/\d+/delete#' => 'Hostel building deleted',
        '#/admin/hostel/buildings#'      => 'Hostel building saved',
        '#/admin/hostel/rooms/bulk#'     => 'Hostel rooms added',
        '#/admin/hostel/rooms/\d+/delete#' => 'Hostel room deleted',
        '#/admin/hostel/rooms#'          => 'Hostel room saved',
        '#/admin/hostel/beds/\d+/toggle#' => 'Hostel bed blocked / unblocked',
        '#/admin/hostel/allocations/\d+/vacate#' => 'Student left hostel bed',
        '#/admin/hostel/allocations/\d+/shift#' => 'Student shifted to another bed',
        '#/admin/hostel/allocate#'       => 'Student given a hostel bed',
        '#/admin/transport/fee-head#'    => 'Transport fee head saved',
        '#/admin/transport/areas/\d+/delete#' => 'Transport area deleted',
        '#/admin/transport/areas#'       => 'Transport area saved',
        '#/admin/transport/area-fees/generate#' => 'Area fees copied from another session',
        '#/admin/transport/area-fees#'   => 'Area fees saved',
        '#/admin/transport/apply#'       => 'Student transport fees updated',
        '#/admin/transport/buses/\d+/token#' => 'Bus live location link changed',
        '#/admin/transport/buses/\d+/delete#' => 'Bus deleted',
        '#/admin/transport/buses#'       => 'Bus saved',
        '#/admin/transport/trips/copy#'  => 'Bus trips copied',
        '#/admin/transport/trips/\d+/delete#' => 'Bus trip deleted',
        '#/admin/transport/trips#'       => 'Bus trip saved',
        '#/admin/transport/assign/bulk#' => 'Transport bulk update',
        '#/admin/transport/assign/\d+#'  => 'Student transport changed',
        '#/admin/transport/student/\d+/area#' => 'Student transport area changed',
        '#/admin/transport/student/\d+#' => 'Student transport saved',
        '#/admin/transport/concession/\d+#' => 'Transport concession saved',
        '#/admin/transport/collect/\d+/pay#' => 'Transport fee collected',
        '#/admin/config/class-teachers#' => 'Class teachers saved',
        '#/admin/config/subject-teachers#' => 'Subject teachers saved',
        '#/admin/config/teachers/copy#'  => 'Teachers copied from another session',
        '#/admin/fees/heads/\d+/delete#' => 'Fee head deleted',
        '#/admin/fees/heads#'            => 'Fee head saved',
        '#/admin/fees/structure/copy#'   => 'Fee structure copied from another session',
        '#/admin/fees/structure#'        => 'Fee structure saved',
        '#/admin/fees/months#'           => 'Fee months saved',
        '#/admin/fees/concession-types/\d+/delete#' => 'Concession type deleted',
        '#/admin/fees/concession-types#' => 'Concession type saved',
        '#/admin/fees/apply#'            => 'Student bills updated',
        '#/admin/fees/student/\d+/pay#'  => 'Fee collected',
        '#/admin/fees/student/\d+/heads#' => 'Student fee changed',
        '#/admin/fees/student/\d+/options#' => 'Student concession / hostel changed',
        '#/admin/fees/student/\d+/regenerate#' => 'Student bill rebuilt',
        '#/admin/fees/receipt/\d+/cancel#' => 'Fee receipt cancelled',
        '#/admin/staff/designations/\d+/delete#' => 'Designation deleted',
        '#/admin/staff/designations#'    => 'Designation saved',
        '#/admin/staff/\d+/status#'      => 'Staff enabled / disabled',
        '#/admin/staff/\d+/edit#'        => 'Staff details edited',
        '#/admin/staff/new#'             => 'Staff added',
        '#/admin/applications/online#'   => 'Parents’ admission link opened / closed',
        '#/admin/applications/\d+/admit#' => 'Admission granted from application',
        '#/admin/applications/\d+/reject#' => 'Application rejected',
        '#/admin/applications/\d+/reopen#' => 'Application reopened',
        '#/admin/applications/\d+/edit#'  => 'Application edited',
        '#/admin/applications/new#'      => 'Application entered by staff',
        '#/admin/masters/quick#'         => 'Caste / sub-caste added from student form',
        '#/admin/masters/(caste|sub)/\d+/delete#' => 'Caste / sub-caste removed',
        '#/admin/masters/list/\d+/delete#' => 'Student master entry removed',
        '#/admin/masters/list#'          => 'Student master saved (religion / category / gender)',
        '#/admin/masters#'               => 'Caste / sub-caste saved',
        '#/admin/students/bulk#'         => 'Students bulk updated',
        '#/admin/students/houses#'       => 'Houses assigned',
        '#/admin/masters/house/\d+/delete#' => 'House removed',
        '#/admin/masters/house#'         => 'House saved',
        '#/admin/students/documents/\d+/cancel#' => 'Certificate cancelled',
        '#/admin/students/\d+/documents#' => 'Certificate issued',
        '#/admin/students/\d+/status#'   => 'Student enabled / disabled',
        '#/admin/students/\d+/edit#'     => 'Student details edited',
        '#/admin/subjects/ready#'        => 'Ready subjects added',
        '#/admin/subjects/assign#'       => 'Subjects assigned to class',
        '#/admin/subjects/copy#'         => 'Subjects copied from session',
        '#/admin/subjects/\d+/delete#'   => 'Subject deleted',
        '#/admin/subjects#'              => 'Subject saved',
        '#/admin/config/months/\d+/generate#' => 'Session months generated',
        '#/admin/config/months/\d+/delete#'   => 'Session month removed',
        '#/admin/config/months#'         => 'Session month saved',
        '#/admin/config/sessions#'       => 'Session settings changed',
        '#/admin/config/#'               => 'Classes & sections changed',
        '#/admin/admission/sibling/find#' => 'Parent looked up by Aadhaar',
        '#/admin/admission/sibling#'     => 'Sibling admitted',
        '#/admin/admission#'             => 'New admission',
        '#/admin/students/\d+/password#' => 'Password reset',
        '#/admin/school-profile#'        => 'School profile updated',
        '#/admin/profile/password#'      => 'Own password changed',
        '#/admin/profile$#'              => 'Own profile updated',
    ];

    public static function actionFor(string $path): string
    {
        foreach (self::ACTIONS as $re => $label) {
            if (preg_match($re, $path)) {
                return $label;
            }
        }

        return 'Change';
    }

    /** Who is acting: a school staff member or a platform user (null for parents / students / guests) */
    public static function actor(): ?array
    {
        $su = session('school_user');
        if ($su && ! in_array($su['role_key'], ['parent', 'student'], true) && str_contains(current_url(), '/s/')) {
            return ['school_id' => $su['school_id'], 'user_id' => $su['id'], 'name' => $su['name'], 'role' => $su['role_name']];
        }
        $sa = session('sa_user');
        if ($sa) {
            return ['school_id' => null, 'user_id' => $sa['id'], 'name' => $sa['name'], 'role' => $sa['role_name']];
        }

        return null;
    }

    public static function write(string $action, ?string $details = null, ?array $actor = null): void
    {
        $actor ??= self::actor();
        if (! $actor) {
            return;
        }
        $req = service('request');
        try {
            db_connect()->table('activity_logs')->insert([
                'school_id'  => $actor['school_id'],
                'user_id'    => $actor['user_id'],
                'user_name'  => mb_substr($actor['name'], 0, 120),
                'role'       => mb_substr($actor['role'], 0, 60),
                'action'     => mb_substr($action, 0, 120),
                'details'    => $details !== null ? mb_substr(strip_tags($details), 0, 500) : null,
                'method'     => strtoupper($req->getMethod()),
                'path'       => mb_substr('/' . ltrim($req->getUri()->getPath(), '/'), 0, 255),
                'ip'         => $req->getIPAddress(),
                'user_agent' => mb_substr((string) $req->getUserAgent(), 0, 255),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Activity log failed: ' . $e->getMessage());   // logging must never break the page
        }
    }

    /** Delete entries older than 30 days. Returns rows deleted. */
    public static function purge(int $days = self::KEEP_DAYS): int
    {
        $db = db_connect();
        $db->table('activity_logs')->where('created_at <', date('Y-m-d H:i:s', strtotime("-{$days} days")))->delete();

        return $db->affectedRows();
    }

    /** Run the purge at most once a day (called on page loads; the cron command does the same) */
    public static function purgeDaily(): void
    {
        if (cache('activity_purged_on') !== date('Y-m-d')) {
            self::purge();
            cache()->save('activity_purged_on', date('Y-m-d'), DAY);
        }
    }
}
