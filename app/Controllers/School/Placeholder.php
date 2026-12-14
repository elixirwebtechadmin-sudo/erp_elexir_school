<?php

namespace App\Controllers\School;

/** Menu items that are not built yet open this page with their icon. */
class Placeholder extends BaseSchool
{
    public function index(string $slug, string $item)
    {
        $item  = preg_replace('/[^a-z0-9\-]/', '', strtolower($item));
        $title = ucwords(str_replace('-', ' ', $item));
        $icons = ['school-profile' => 'gear', 'subjects' => 'book', 'roles-permissions' => 'key', 'sms-email-settings' => 'mega', 'autogenerate-timetable' => 'magic',
            'salary-slip' => 'slip', 'promote-students' => 'cap', 'id-cards' => 'cap', 'transfer-certificate' => 'form', 'documents' => 'form'];
        $groups = ['employees' => 'wallet', 'salary-structure' => 'wallet', 'process-payroll' => 'wallet', 'leave-management' => 'wallet', 'payslips' => 'wallet',
            'new-enquiry' => 'form', 'applications' => 'form', 'admission-test' => 'form', 'admission-fee' => 'form', 'all-staff' => 'team', 'add-staff' => 'team', 'departments' => 'team', 'staff-id-cards' => 'team',
            'collect-fee' => 'rupee', 'fee-structure' => 'rupee', 'fee-due-list' => 'rupee', 'concessions' => 'rupee', 'fee-receipts' => 'rupee', 'online-payments' => 'rupee',
            'routes' => 'bus', 'vehicles' => 'bus', 'drivers' => 'bus', 'stops' => 'bus', 'assign-students' => 'bus', 'transport-fees' => 'bus',
            'hostels' => 'bed', 'rooms' => 'bed', 'allocate-room' => 'bed', 'hostel-fees' => 'bed', 'visitors' => 'bed',
            'student-attendance' => 'check', 'staff-attendance' => 'check', 'leave-requests' => 'check', 'attendance-report' => 'check',
            'mark-bus-attendance' => 'busCheck', 'live-tracking' => 'busCheck', 'bus-attendance-report' => 'busCheck',
            'send-sms' => 'mega', 'send-notice' => 'mega', 'whatsapp-message' => 'mega', 'email' => 'mega', 'message-history' => 'mega',
            'books' => 'book', 'issue-book' => 'book', 'return-book' => 'book', 'members' => 'book', 'fines' => 'book',
            'exam-schedule' => 'exam', 'marks-entry' => 'exam', 'grade-system' => 'exam', 'report-cards' => 'exam', 'admit-cards' => 'exam',
            'staff-notices' => 'chat', 'staff-chat' => 'chat', 'meetings' => 'chat', 'circulars' => 'chat',
            'all-tasks' => 'task', 'assign-task' => 'task', 'my-tasks' => 'task', 'task-report' => 'task',
            'class-timetable' => 'clock', 'teacher-timetable' => 'clock', 'substitutions' => 'clock', 'exam-timetable' => 'clock',
            'income' => 'ledger', 'expenses' => 'ledger', 'day-book' => 'ledger', 'ledger' => 'ledger', 'bank-accounts' => 'ledger',
            'inventory' => 'tool', 'stock-in-out' => 'tool', 'suppliers' => 'tool', 'assets' => 'tool', 'room-bookings' => 'av', 'equipment' => 'av', 'schedule' => 'av',
            'receive-donation' => 'heart', 'donors' => 'heart', 'donation-receipts' => 'heart', 'donation-report' => 'heart',
            'student-reports' => 'chart', 'fee-reports' => 'chart', 'attendance-reports' => 'chart', 'staff-reports' => 'chart', 'custom-report' => 'chart',
            'school-summary' => 'report', 'class-wise-strength' => 'report', 'results-analysis' => 'report', 'annual-report' => 'report'];

        return $this->render('soon', ['title' => $title, 'page' => 'm-' . $item, 'icon' => $icons[$item] ?? $groups[$item] ?? 'gear']);
    }
}
