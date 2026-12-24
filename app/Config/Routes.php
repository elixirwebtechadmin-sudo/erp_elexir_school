<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
// School sign-in: common page (search your school) and each school's own page
$routes->get('/', 'SchoolLogin::index');
$routes->get('school-search', 'SchoolLogin::search');
$routes->get('s/(:segment)', 'SchoolLogin::school/$1');
$routes->post('s/(:segment)/login', 'SchoolLogin::attempt/$1');
$routes->get('s/(:segment)/logout', 'SchoolLogin::logout/$1');
$routes->get('s/(:segment)/sso', 'Sso::index/$1');                                                // mobile app: one-time link into the website

// Mobile app API (JSON). Sign in gives a bearer token; send it as "Authorization: Bearer …"
$routes->group('api/v1', static function ($routes) {
    $routes->get('schools', 'Api\Auth::schools');
    $routes->post('login', 'Api\Auth::login');
    $routes->get('me', 'Api\Auth::me', ['filter' => 'apiauth']);
    $routes->post('logout', 'Api\Auth::logout', ['filter' => 'apiauth']);
    $routes->post('web-session', 'Api\Auth::webSession', ['filter' => 'apiauth']);
    $routes->post('device', 'Api\Auth::device', ['filter' => 'apiauth']);                        // FCM token of this phone (push notifications)
    // parent / student: the same data as the parent portal pages; ?child=<student id> picks the child (own children / siblings only)
    $routes->group('family', ['namespace' => 'App\Controllers\Family', 'filter' => 'apiauth:family'], static function ($routes) {
        $routes->get('home', 'Home::index/app');
        $routes->get('attendance', 'Pages::attendance/app');
        $routes->get('results', 'Pages::results/app');
        $routes->get('fees', 'Pages::fees/app');
        $routes->get('transport', 'Pages::transport/app');
        $routes->get('transport/live', 'Pages::transportLive/app');
        $routes->get('profile', 'Pages::profile/app');
        $routes->post('password', 'Pages::password/app');
        $routes->get('timetable', 'Timetable::index/app');
        $routes->get('activities', 'Activities::index/app');
        $routes->get('library', 'Library::index/app');
        $routes->get('messages/(:segment)', 'Messages::index/app/$1');
        $routes->get('message/(:num)', 'Messages::show/app/$1');
        $routes->post('message/(:num)/reply', 'Messages::reply/app/$1');
        $routes->get('message-file/(:num)', 'Messages::file/app/$1');
    });
});
$routes->get('s/(:segment)/apply', 'Apply::form/$1');                       // public admission form for parents
$routes->post('s/(:segment)/apply', 'Apply::submit/$1');
$routes->get('s/(:segment)/apply/(:alphanum)', 'Apply::view/$1/$2');
$routes->get('track/(:alphanum)', 'Track::page/$1');                    // bus live location: driver's page (secret link per bus)
$routes->post('track/(:alphanum)', 'Track::post/$1');
$routes->get('track/(:alphanum)/update', 'Track::get/$1');            // for GPS devices: ?lat=&lng=&speed=        // the parent's private view / print link

// School admin panel: /s/{slug}/admin
$routes->group('s/(:segment)/admin', ['namespace' => 'App\Controllers\School', 'filter' => 'schoolauth:admin'], static function ($routes) {
    $routes->get('/', 'Dashboard::index/$1');
    $routes->get('dashboard/data', 'Dashboard::data/$1');
    $routes->get('import/students', 'BulkImport::students/$1');                                  // bulk insert from Excel
    $routes->post('import/students/check', 'BulkImport::studentsCheck/$1');
    $routes->post('import/students/run', 'BulkImport::studentsRun/$1');
    $routes->get('import/staff', 'BulkImport::staff/$1');
    $routes->post('import/staff/check', 'BulkImport::staffCheck/$1');
    $routes->post('import/staff/run', 'BulkImport::staffRun/$1');
    $routes->get('calendar', 'SchoolCalendar::index/$1');                                      // school calendar: events, celebrations, holidays
    $routes->get('calendar/month', 'SchoolCalendar::month/$1');
    $routes->get('calendar/list', 'SchoolCalendar::listData/$1');
    $routes->post('calendar/save', 'SchoolCalendar::save/$1');
    $routes->post('calendar/delete', 'SchoolCalendar::delete/$1');
    $routes->post('calendar/import', 'SchoolCalendar::import/$1');
    $routes->post('calendar/import/check', 'SchoolCalendar::import/$1');                                     // dashboard panels (JSON, cached 2 min)
    $routes->get('config', 'Configuration::index/$1');
    $routes->get('config/app-push', 'AppPush::index/$1');                                          // Firebase key (JSON upload) & push settings – admin only
    $routes->post('config/app-push/upload', 'AppPush::upload/$1');
    $routes->post('config/app-push/check', 'AppPush::check/$1');
    $routes->post('config/app-push/test', 'AppPush::test/$1');
    $routes->post('config/app-push/settings', 'AppPush::settings/$1');
    $routes->post('config/app-push/remove', 'AppPush::remove/$1');
    $routes->post('my-session', 'Configuration::workSession/$1');                                    // own working session / whole school
    $routes->post('config/sessions/(:num)/(:alpha)', 'Configuration::session/$1/$2/$3');      // activate | deactivate | current
    $routes->post('config/classes', 'Configuration::addClass/$1');
    $routes->post('config/classes/(:num)/(:alpha)', 'Configuration::classAction/$1/$2/$3');   // rename | up | down | delete | section
    $routes->post('config/sections/(:num)/(:alpha)', 'Configuration::sectionAction/$1/$2/$3'); // capacity | delete
    $routes->post('config/running', 'Configuration::running/$1');                              // switch classes / sections on or off in a session
    $routes->get('config/months/(:num)', 'SessionMonths::index/$1/$2');                        // a session's months: collection, due date, fine
    $routes->post('config/months/(:num)', 'SessionMonths::save/$1/$2');
    $routes->post('config/months/(:num)/generate', 'SessionMonths::generate/$1/$2');
    $routes->post('config/months/(:num)/delete/(:num)', 'SessionMonths::delete/$1/$2/$3');
    $routes->get('subjects', 'Subjects::index/$1');                                              // subjects, and which classes / sections study them
    $routes->post('subjects', 'Subjects::save/$1');
    $routes->post('subjects/ready', 'Subjects::ready/$1');
    $routes->post('subjects/assign', 'Subjects::assign/$1');
    $routes->post('subjects/copy', 'Subjects::copy/$1');
    $routes->post('subjects/(:num)/delete', 'Subjects::delete/$1/$2');
    $routes->get('applications', 'Applications::index/$1');                                      // admission applications (parents' link + staff entry)
    $routes->get('applications/list', 'Applications::list/$1');
    $routes->get('applications/new', 'Applications::new/$1');
    $routes->post('applications/new', 'Applications::create/$1');
    $routes->post('applications/online', 'Applications::online/$1');
    $routes->get('applications/(:num)', 'Applications::show/$1/$2');
    $routes->get('applications/(:num)/edit', 'Applications::edit/$1/$2');
    $routes->post('applications/(:num)/edit', 'Applications::update/$1/$2');
    $routes->post('applications/(:num)/reject', 'Applications::reject/$1/$2');
    $routes->post('applications/(:num)/reopen', 'Applications::reopen/$1/$2');
    $routes->post('applications/(:num)/admit', 'Applications::admit/$1/$2');
    $routes->get('applications/(:num)/print', 'Applications::print/$1/$2');
    $routes->get('admission', 'Admission::new/$1');
    $routes->post('admission', 'Admission::create/$1');
    $routes->get('admission/sibling', 'Admission::sibling/$1');
    $routes->post('admission/sibling/find', 'Admission::findParent/$1');
    $routes->post('admission/sibling', 'Admission::createSibling/$1');
    $routes->get('admission/done', 'Admission::done/$1');
    $routes->get('config/class-teachers', 'Teachers::classTeachers/$1');                           // class teacher & subject teachers per session
    $routes->post('config/class-teachers', 'Teachers::saveClassTeachers/$1');
    $routes->get('config/subject-teachers', 'Teachers::subjectTeachers/$1');
    $routes->post('config/subject-teachers', 'Teachers::saveSubjectTeachers/$1');
    $routes->post('config/teachers/copy', 'Teachers::copy/$1');
    $routes->get('attendance/mark', 'Attendance::mark/$1');                                      // attendance: class / bus / hostel
    $routes->post('attendance/mark', 'Attendance::save/$1');
    $routes->post('attendance/holiday', 'Attendance::holiday/$1');
    $routes->get('attendance/report/(:segment)', 'Attendance::report/$1/$2');
    $routes->get('attendance/daily/list', 'Attendance::dailyList/$1');
    $routes->get('attendance/range/list', 'Attendance::rangeList/$1');
    $routes->get('attendance/range/totals', 'Attendance::rangeTotals/$1');
    $routes->get('hostel/buildings', 'Hostel::buildings/$1');                                     // hostel mgmt
    $routes->post('hostel/buildings', 'Hostel::saveBuilding/$1');
    $routes->post('hostel/buildings/(:num)/delete', 'Hostel::deleteBuilding/$1/$2');
    $routes->get('hostel/rooms', 'Hostel::rooms/$1');
    $routes->post('hostel/rooms', 'Hostel::saveRoom/$1');
    $routes->post('hostel/rooms/bulk', 'Hostel::bulkRooms/$1');
    $routes->post('hostel/rooms/(:num)/delete', 'Hostel::deleteRoom/$1/$2');
    $routes->post('hostel/beds/(:num)/toggle', 'Hostel::toggleBed/$1/$2');
    $routes->get('hostel/beds/free', 'Hostel::freeBeds/$1');
    $routes->get('hostel/allocate', 'Hostel::allocate/$1');
    $routes->post('hostel/allocate', 'Hostel::assign/$1');
    $routes->get('hostel/allocate/students', 'Hostel::searchStudents/$1');
    $routes->get('hostel/allocate/fees', 'Hostel::feePreview/$1');
    $routes->post('hostel/allocations/(:num)/vacate', 'Hostel::vacate/$1/$2');
    $routes->post('hostel/allocations/(:num)/shift', 'Hostel::shift/$1/$2');
    $routes->get('hostel/students', 'Hostel::students/$1');
    $routes->get('hostel/students/list', 'Hostel::studentsList/$1');
    $routes->get('hostel/fees', 'Hostel::fees/$1');
    $routes->get('transport/fee-head', 'TransportSetup::feeHead/$1');                              // transport mgmt: setup
    $routes->post('transport/fee-head', 'TransportSetup::saveFeeHead/$1');
    $routes->get('transport/areas', 'TransportSetup::areas/$1');
    $routes->post('transport/areas', 'TransportSetup::saveArea/$1');
    $routes->post('transport/areas/(:num)/delete', 'TransportSetup::deleteArea/$1/$2');
    $routes->get('transport/area-fees', 'TransportSetup::areaFees/$1');
    $routes->post('transport/area-fees', 'TransportSetup::saveAreaFees/$1');
    $routes->post('transport/area-fees/generate', 'TransportSetup::generateFees/$1');
    $routes->post('transport/apply', 'TransportSetup::apply/$1');
    $routes->get('transport/buses', 'TransportSetup::buses/$1');
    $routes->post('transport/buses', 'TransportSetup::saveBus/$1');
    $routes->post('transport/buses/(:num)/token', 'TransportSetup::newToken/$1/$2');
    $routes->post('transport/buses/(:num)/delete', 'TransportSetup::deleteBus/$1/$2');
    $routes->get('transport/live', 'TransportSetup::live/$1');
    $routes->get('transport/live.json', 'TransportSetup::liveJson/$1');
    $routes->get('transport/trips', 'TransportSetup::trips/$1');
    $routes->post('transport/trips', 'TransportSetup::saveTrip/$1');
    $routes->post('transport/trips/copy', 'TransportSetup::copyTrips/$1');
    $routes->post('transport/trips/(:num)/delete', 'TransportSetup::deleteTrip/$1/$2');
    $routes->get('transport/assign', 'TransportStudents::assign/$1');                             // transport mgmt: students
    $routes->get('transport/assign/list', 'TransportStudents::assignList/$1');
    $routes->get('transport/assign/summary', 'TransportStudents::summary/$1');
    $routes->post('transport/assign/bulk', 'TransportStudents::bulk/$1');
    $routes->post('transport/assign/(:num)', 'TransportStudents::saveRow/$1/$2');
    $routes->get('transport/student/(:num)', 'TransportStudents::student/$1/$2');
    $routes->post('transport/student/(:num)', 'TransportStudents::saveStudent/$1/$2');
    $routes->post('transport/student/(:num)/area', 'TransportStudents::changeArea/$1/$2');
    $routes->get('transport/concession', 'TransportStudents::concession/$1');
    $routes->get('transport/concession/list', 'TransportStudents::concessionList/$1');
    $routes->post('transport/concession/(:num)', 'TransportStudents::saveConcession/$1/$2');
    $routes->get('transport/report', 'TransportStudents::report/$1');
    $routes->get('transport/report/list', 'TransportStudents::reportList/$1');
    $routes->get('transport/report/totals', 'TransportStudents::reportTotals/$1');
    $routes->get('transport/collect', 'TransportStudents::collect/$1');                           // transport fee collection (separate from Collect Fee)
    $routes->get('transport/collect/(:num)', 'FeeCollect::transportStudent/$1/$2');
    $routes->post('transport/collect/(:num)/pay', 'FeeCollect::transportPay/$1/$2');
    $routes->get('fees/heads', 'FeeSetup::headsPage/$1');                                          // fee management: setup
    $routes->post('fees/heads', 'FeeSetup::saveHead/$1');
    $routes->post('fees/heads/(:num)/delete', 'FeeSetup::deleteHead/$1/$2');
    $routes->get('fees/structure', 'FeeSetup::structure/$1');
    $routes->post('fees/structure', 'FeeSetup::saveStructure/$1');
    $routes->post('fees/structure/copy', 'FeeSetup::copyStructure/$1');
    $routes->get('fees/months', 'FeeSetup::months/$1');
    $routes->post('fees/months', 'FeeSetup::saveMonths/$1');
    $routes->get('fees/concession-types', 'FeeSetup::concessionTypes/$1');
    $routes->post('fees/concession-types', 'FeeSetup::saveConcessionType/$1');
    $routes->post('fees/concession-types/(:num)/delete', 'FeeSetup::deleteConcessionType/$1/$2');
    $routes->post('fees/apply', 'FeeSetup::apply/$1');
    $routes->get('fees/collect', 'FeeCollect::index/$1');                                          // fee management: collection
    $routes->get('fees/collect/list', 'FeeCollect::list/$1');
    $routes->get('fees/student/(:num)', 'FeeCollect::student/$1/$2');
    $routes->post('fees/student/(:num)/pay', 'FeeCollect::pay/$1/$2');
    $routes->post('fees/student/(:num)/heads', 'FeeCollect::saveHeads/$1/$2');
    $routes->post('fees/student/(:num)/options', 'FeeCollect::options/$1/$2');
    $routes->post('fees/student/(:num)/regenerate', 'FeeCollect::regenerate/$1/$2');
    $routes->get('fees/receipt/(:num)', 'FeeCollect::receipt/$1/$2');
    $routes->post('fees/receipt/(:num)/cancel', 'FeeCollect::cancel/$1/$2');
    $routes->get('fee-reports/([a-z-]+)', 'FeeReportsPlus::index/$1/$2');                              // Fee Reports menu (all reports)
    $routes->get('fee-reports/([a-z-]+)/data', 'FeeReportsPlus::data/$1/$2');
    $routes->get('fee-reports/([a-z-]+)/print', 'FeeReportsPlus::print/$1/$2');
    $routes->get('fees/concession', 'FeeReports::concessionStudents/$1');                          // fee management: reports
    $routes->get('fees/concession/list', 'FeeReports::concessionStudentsList/$1');
    $routes->get('fees/concession-report', 'FeeReports::concessionReport/$1');
    $routes->get('fees/concession-report/list', 'FeeReports::concessionReportList/$1');
    $routes->get('fees/due', 'FeeReports::due/$1');
    $routes->get('fees/due/list', 'FeeReports::dueList/$1');
    $routes->get('fees/due/totals', 'FeeReports::dueTotals/$1');
    $routes->get('fees/receipts', 'FeeReports::receipts/$1');
    $routes->get('fees/receipts/list', 'FeeReports::receiptsList/$1');
    $routes->get('fees/receipts/totals', 'FeeReports::receiptsTotals/$1');
    $routes->get('staff', 'Staff::index/$1');                                                      // staff management
    $routes->get('staff/photos', 'Photos::staff/$1');                                                // department-wise staff photo crop or direct upload
    $routes->get('staff/photos/list', 'Photos::staffList/$1');
    $routes->post('staff/photos/(:num)', 'Photos::staffUpload/$1/$2');
    $routes->post('staff/photos/(:num)/remove', 'Photos::staffRemove/$1/$2');
    $routes->get('staff/disabled', 'Staff::disabled/$1');
    $routes->get('staff/list', 'Staff::list/$1');
    $routes->get('staff/new', 'Staff::new/$1');
    $routes->post('staff/new', 'Staff::create/$1');
    $routes->get('staff/designations', 'Staff::designationsPage/$1');
    $routes->post('staff/designations', 'Staff::saveDesignation/$1');
    $routes->post('staff/designations/(:num)/delete', 'Staff::deleteDesignation/$1/$2');
    $routes->get('staff/(:num)/edit', 'Staff::edit/$1/$2');
    $routes->post('staff/(:num)/edit', 'Staff::update/$1/$2');
    $routes->post('staff/(:num)/status', 'Staff::status/$1/$2');
    $routes->get('masters', 'Masters::index/$1');                                                // student masters: caste & sub-caste, religion, category, gender
    $routes->post('masters/caste', 'Masters::saveCaste/$1');
    $routes->post('masters/caste/(:num)/delete', 'Masters::deleteCaste/$1/$2');
    $routes->post('masters/sub', 'Masters::saveSub/$1');
    $routes->post('masters/sub/(:num)/delete', 'Masters::deleteSub/$1/$2');
    $routes->post('masters/ready', 'Masters::ready/$1');
    $routes->post('masters/house', 'Masters::saveHouse/$1');
    $routes->post('masters/house/(:num)/delete', 'Masters::deleteHouse/$1/$2');
    $routes->post('masters/quick', 'Masters::quick/$1');
    $routes->post('masters/list', 'Masters::saveMaster/$1');
    $routes->post('masters/list/(:num)/delete', 'Masters::deleteMaster/$1/$2');
    $routes->get('students', 'Students::index/$1');
    $routes->get('students/list', 'Students::list/$1');
    $routes->get('students/photos', 'Photos::students/$1');                                          // class / section-wise photo crop or direct upload
    $routes->get('students/photos/list', 'Photos::studentList/$1');
    $routes->post('students/photos/(:num)', 'Photos::studentUpload/$1/$2');
    $routes->post('students/photos/(:num)/remove', 'Photos::studentRemove/$1/$2');
    $routes->get('students/caste', 'BulkStudents::caste/$1');                                      // class-wise religion / category / caste
    $routes->get('students/houses', 'Houses::index/$1');                                           // house assign with auto-share
    $routes->get('students/houses/data', 'Houses::data/$1');
    $routes->post('students/houses', 'Houses::save/$1');
    $routes->get('students/bulk', 'BulkStudents::index/$1');                                      // class-wise spreadsheet editing
    $routes->get('students/bulk/data', 'BulkStudents::data/$1');
    $routes->post('students/bulk', 'BulkStudents::save/$1');
    $routes->get('students/documents/(:num)', 'Documents::print/$1/$2');                           // TC, bonafide, travel NOC, defaulter notice
    $routes->post('students/documents/(:num)/cancel', 'Documents::cancel/$1/$2');
    $routes->get('students/(:num)', 'Students::show/$1/$2');
    $routes->get('students/(:num)/edit', 'Students::edit/$1/$2');
    $routes->post('students/(:num)/edit', 'Students::update/$1/$2');
    $routes->post('students/(:num)/status', 'Students::status/$1/$2');
    $routes->get('students/(:num)/print', 'Students::printProfile/$1/$2');
    $routes->post('students/(:num)/documents', 'Documents::issue/$1/$2');
    $routes->post('students/(:num)/password', 'Students::password/$1/$2');
    $routes->get('activity', 'Activity::index/$1');
    $routes->get('activity/list', 'Activity::list/$1');
    $routes->get('school-profile', 'SchoolProfile::index/$1');
    $routes->post('school-profile', 'SchoolProfile::save/$1');
    $routes->get('profile', 'Profile::index/$1');
    $routes->post('profile', 'Profile::save/$1');
    $routes->post('profile/password', 'Profile::password/$1');
    $routes->get('tt/periods', 'TimetableSetup::periods/$1');                                       // timetable
    $routes->post('tt/periods', 'TimetableSetup::savePeriods/$1');
    $routes->get('tt/availability/(:segment)', 'TimetableSetup::availability/$1/$2');
    $routes->post('tt/availability/(:segment)', 'TimetableSetup::saveAvailability/$1/$2');
    $routes->get('tt/teachers', 'TimetableSetup::teachers/$1');
    $routes->post('tt/teachers', 'TimetableSetup::saveTeacher/$1');
    $routes->get('tt/setup', 'TimetableSetup::setup/$1');
    $routes->post('tt/setup', 'TimetableSetup::saveSetup/$1');
    $routes->get('tt/versions', 'TimetableVersions::index/$1');
    $routes->post('tt/generate', 'TimetableVersions::generate/$1');
    $routes->post('tt/versions/(:num)/apply', 'TimetableVersions::apply/$1/$2');
    $routes->post('tt/versions/(:num)/copy', 'TimetableVersions::copy/$1/$2');
    $routes->post('tt/versions/(:num)/rename', 'TimetableVersions::rename/$1/$2');
    $routes->post('tt/versions/(:num)/delete', 'TimetableVersions::delete/$1/$2');
    $routes->get('tt/editor', 'TimetableVersions::editor/$1');
    $routes->get('tt/editor/(:num)', 'TimetableVersions::editor/$1/$2');
    $routes->post('tt/editor/(:num)', 'TimetableVersions::saveEditor/$1/$2');
    $routes->get('tt/view/(:segment)', 'TimetableVersions::view/$1/$2');
    $routes->get('promotion', 'StudentPromotion::index/$1');                                     // student promotion into the next session
    $routes->post('promotion', 'StudentPromotion::promote/$1');
    $routes->get('promotion/history', 'StudentPromotion::history/$1');
    $routes->get('promotion/history/data', 'StudentPromotion::historyData/$1');
    $routes->post('promotion/undo', 'StudentPromotion::undo/$1');
    $routes->get('staff-promotion', 'StaffPromotion::index/$1');                                 // staff promotion / increment / transfer
    $routes->get('staff-promotion/staff', 'StaffPromotion::staffData/$1');
    $routes->get('staff-promotion/history', 'StaffPromotion::historyData/$1');
    $routes->post('staff-promotion/save', 'StaffPromotion::save/$1');
    $routes->post('staff-promotion/undo/(:num)', 'StaffPromotion::undo/$1/$2');
    // ID cards (students: transport / regular; staff)
    $routes->get('fees/deposits', 'Deposits::index/$1');
    $routes->get('fees/deposits/data', 'Deposits::data/$1');
    $routes->get('fees/deposits/(:num)', 'Deposits::show/$1/$2');
    $routes->post('fees/deposits/(:num)/settle', 'Deposits::settle/$1/$2');
    $routes->post('fees/deposits/refund/(:num)/cancel', 'Deposits::cancel/$1/$2');
    $routes->get('fees/deposits/voucher/(:num)', 'Deposits::voucher/$1/$2');
    // Exams & hall tickets
    $routes->get('exams/marks', 'Marks::index/$1');
    $routes->get('exams/marks/data', 'Marks::data/$1');
    $routes->post('exams/marks/save', 'Marks::save/$1');
    $routes->get('exams/marks/export', 'Marks::export/$1');
    $routes->post('exams/marks/import', 'Marks::import/$1');
    $routes->post('exams/marks/submit', 'Marks::submit/$1');
    $routes->post('exams/marks/unlock', 'Marks::unlock/$1');
    $routes->get('exams/marks/history', 'Marks::history/$1');
    $routes->get('exams/marks/consolidated', 'Marks::consolidated/$1');
    $routes->get('exams/co', 'ReportCardsController::co/$1');
    $routes->get('exams/co/data', 'ReportCardsController::coData/$1');
    $routes->post('exams/co/save', 'ReportCardsController::coSave/$1');
    $routes->get('exams/report-setup', 'ReportCardsController::setup/$1');
    $routes->post('exams/report-setup/settings', 'ReportCardsController::saveSettings/$1');
    $routes->post('exams/report-setup/exam', 'ReportCardsController::saveExam/$1');
    $routes->post('exams/report-setup/scale', 'ReportCardsController::saveScale/$1');
    $routes->get('exams/report-cards', 'ReportCardsController::cards/$1');
    $routes->get('exams/report-cards/list', 'ReportCardsController::cardList/$1');
    $routes->get('exams/report-cards/print', 'ReportCardsController::print/$1');
    $routes->get('exams', 'Exams::index/$1');
    $routes->post('exams/save', 'Exams::save/$1');
    $routes->post('exams/(:num)/delete', 'Exams::delete/$1/$2');
    $routes->get('exams/schedule', 'Exams::schedule/$1');
    $routes->get('exams/schedule/data', 'Exams::scheduleData/$1');
    $routes->post('exams/schedule/save', 'Exams::saveSchedule/$1');
    $routes->get('exams/timetable', 'Exams::timetable/$1');
    $routes->get('exams/tickets', 'Exams::tickets/$1');
    $routes->get('exams/tickets/data', 'Exams::ticketData/$1');
    $routes->get('exams/tickets/print', 'Exams::print/$1');
    $routes->post('exams/tickets/release', 'Exams::release/$1');
    $routes->post('exams/tickets/printed', 'Exams::printed/$1');
    $routes->get('leave-requests', 'LeaveRequests::index/$1');
    $routes->get('leave-requests/data', 'LeaveRequests::data/$1');
    $routes->post('leave-requests/(:num)/approve', 'LeaveRequests::approve/$1/$2');
    $routes->post('leave-requests/(:num)/reject', 'LeaveRequests::reject/$1/$2');
    $routes->get('leave-requests/(:num)/doc', 'LeaveRequests::doc/$1/$2');
    $routes->get('hr/leave/(:num)/doc', 'LeaveRequests::doc/$1/$2');
    // HR & Payroll
    $routes->get('attendance/staff', 'StaffAttendance::index/$1');
    $routes->get('attendance/staff/day', 'StaffAttendance::dayData/$1');
    $routes->post('attendance/staff/save', 'StaffAttendance::save/$1');
    $routes->get('attendance/staff/month', 'StaffAttendance::month/$1');
    $routes->get('attendance/staff/month/data', 'StaffAttendance::monthData/$1');
    $routes->post('attendance/staff/unpaid', 'StaffAttendance::unpaidDays/$1');
    $routes->post('attendance/staff/settings', 'StaffAttendance::settings/$1');
    $routes->get('hr/leave/rules', 'HrSetup::rules/$1');
    $routes->post('hr/leave/rule', 'HrSetup::saveRule/$1');
    $routes->post('hr/leave/rule/delete', 'HrSetup::deleteRule/$1');
    $routes->get('hr/leave', 'HrSetup::leave/$1');
    $routes->get('hr/leave/data', 'HrSetup::leaveData/$1');
    $routes->get('hr/leave/balances', 'HrSetup::balances/$1');
    $routes->post('hr/leave/save', 'HrSetup::saveLeave/$1');
    $routes->post('hr/leave/(:num)/cancel', 'HrSetup::cancelLeave/$1/$2');
    $routes->post('hr/leave/type', 'HrSetup::saveType/$1');
    $routes->get('hr/leave/quota', 'HrSetup::quota/$1');
    $routes->post('hr/leave/quota', 'HrSetup::saveQuota/$1');
    $routes->get('hr/heads', 'HrSetup::heads/$1');
    $routes->post('hr/heads/save', 'HrSetup::saveHead/$1');
    $routes->post('hr/heads/move', 'HrSetup::moveHead/$1');
    $routes->post('hr/settings', 'HrSetup::saveSettings/$1');
    $routes->get('hr/structure', 'HrSetup::structure/$1');
    $routes->get('hr/structure/data', 'HrSetup::structureData/$1');
    $routes->get('hr/structure/history', 'HrSetup::history/$1');
    $routes->post('hr/structure/save', 'HrSetup::saveStructure/$1');
    $routes->post('hr/structure/delete', 'HrSetup::deleteStructure/$1');
    $routes->get('hr/loans', 'HrLoans::index/$1');
    $routes->get('hr/loans/data', 'HrLoans::data/$1');
    $routes->get('hr/loans/(:num)', 'HrLoans::show/$1/$2');
    $routes->post('hr/loans/save', 'HrLoans::save/$1');
    $routes->post('hr/loans/(:num)/repay', 'HrLoans::repay/$1/$2');
    $routes->post('hr/loans/(:num)/hold', 'HrLoans::hold/$1/$2');
    $routes->post('hr/loans/(:num)/emi', 'HrLoans::emi/$1/$2');
    $routes->post('hr/loans/(:num)/transfer', 'HrLoans::transfer/$1/$2');
    $routes->post('hr/loans/(:num)/close', 'HrLoans::close/$1/$2');
    $routes->post('hr/loans/(:num)/delete', 'HrLoans::delete/$1/$2');
    $routes->get('hr/salary', 'HrPayroll::index/$1');
    $routes->get('hr/salary/data', 'HrPayroll::data/$1');
    $routes->post('hr/salary/generate', 'HrPayroll::generate/$1');
    $routes->post('hr/salary/(:num)/edit', 'HrPayroll::edit/$1/$2');
    $routes->post('hr/salary/lock', 'HrPayroll::lock/$1');
    $routes->post('hr/salary/remove', 'HrPayroll::remove/$1');
    $routes->get('hr/salary/export', 'HrPayroll::export/$1');
    $routes->post('hr/salary/import', 'HrPayroll::import/$1');
    $routes->get('hr/pay', 'HrPayroll::payPage/$1');
    $routes->post('hr/pay', 'HrPayroll::payNow/$1');
    $routes->post('hr/pay/(:num)/undo', 'HrPayroll::unpay/$1/$2');
    $routes->get('hr/report', 'HrPayroll::report/$1');
    $routes->get('hr/salary-slips', 'HrPayroll::slips/$1');                                          // Salary Slip menu: find & print slips
    $routes->get('hr/salary-slips/data', 'HrPayroll::slipsData/$1');
    $routes->get('hr/report/staff', 'HrPayroll::staffYear/$1');
    $routes->get('hr/payslips', 'HrPayroll::payslips/$1');
    $routes->get('hr/bank', 'HrPayroll::bank/$1');
    $routes->get('hr/bank/preview', 'HrPayroll::bankPreview/$1');
    $routes->get('hr/bank/file', 'HrPayroll::bankFile/$1');
    // Syllabus & class diary
    $routes->get('syllabus', 'Syllabus::index/$1');
    $routes->get('syllabus/subjects', 'Syllabus::subjects/$1');
    $routes->get('syllabus/data', 'Syllabus::data/$1');
    $routes->post('syllabus/save', 'Syllabus::save/$1');
    $routes->post('syllabus/bulk', 'Syllabus::bulk/$1');
    $routes->post('syllabus/delete', 'Syllabus::delete/$1');
    $routes->post('syllabus/move', 'Syllabus::move/$1');
    $routes->post('syllabus/copy', 'Syllabus::copy/$1');
    $routes->get('syllabus/progress', 'Syllabus::progress/$1');
    $routes->get('syllabus/progress/data', 'Syllabus::progressData/$1');
    $routes->get('syllabus/progress/overview', 'Syllabus::overview/$1');
    $routes->post('syllabus/progress/mark', 'Syllabus::mark/$1');
    $routes->get('syllabus/daily', 'Syllabus::daily/$1');
    $routes->get('syllabus/daily/data', 'Syllabus::dailyData/$1');
    $routes->get('syllabus/calendar', 'Syllabus::calendar/$1');
    $routes->get('syllabus/calendar/data', 'Syllabus::calendarData/$1');
    $routes->get('my-periods', 'MyPeriods::index/$1');
    $routes->get('my-periods/data', 'MyPeriods::data/$1');
    $routes->get('my-periods/form', 'MyPeriods::form/$1');
    $routes->post('my-periods/save', 'MyPeriods::save/$1');
    $routes->post('my-periods/delete', 'MyPeriods::delete/$1');
    $routes->get('my-periods/calendar', 'MyPeriods::myCalendar/$1');
    $routes->get('my-periods/calendar/data', 'MyPeriods::myCalendarData/$1');
    $routes->get('my-periods/day', 'MyPeriods::myDay/$1');
    $routes->get('idcards/students', 'IdCardsController::students/$1');
    $routes->get('idcards/staff', 'IdCardsController::staff/$1');
    $routes->get('idcards/list/(student|staff)', 'IdCardsController::list/$1/$2');
    $routes->get('idcards/print/(student|staff)', 'IdCardsController::print/$1/$2');
    $routes->post('idcards/students/printed', 'IdCardsController::printed/$1/student');
    $routes->post('idcards/staff/printed', 'IdCardsController::printed/$1/staff');
    $routes->get('idcards/design/(student|staff)', 'IdCardsController::design/$1/$2');
    $routes->post('idcards/design/(student|staff)', 'IdCardsController::saveDesign/$1/$2');
    // roles & permissions (school admins only – not a module that can be given)
    $routes->get('permissions', 'PermissionsPage::index/$1');
    $routes->post('permissions/designation', 'PermissionsPage::saveDesignation/$1');
    $routes->get('permissions/staff/(:num)', 'PermissionsPage::staffData/$1/$2');
    $routes->post('permissions/staff/(:num)', 'PermissionsPage::saveStaff/$1/$2');
    // activity fees (optional: sports, summer camp…)
    $routes->get('activities', 'Activities::index/$1');
    $routes->post('activities', 'Activities::save/$1');
    $routes->post('activities/upi', 'Activities::upi/$1');
    $routes->post('activities/(:num)/extend', 'Activities::extend/$1/$2');
    $routes->post('activities/(:num)/delete', 'Activities::delete/$1/$2');
    $routes->get('activities/collect', 'Activities::collectPage/$1');
    $routes->get('activities/students', 'Activities::students/$1');
    $routes->get('activities/student/(:num)', 'Activities::student/$1/$2');
    $routes->post('activities/collect/(:num)', 'Activities::collect/$1/$2');
    $routes->get('activities/payments', 'Activities::payments/$1');
    $routes->get('activities/payments/list', 'Activities::paymentsList/$1');
    $routes->get('activities/payments/summary', 'Activities::summary/$1');
    $routes->post('activities/payments/(:num)/verify', 'Activities::verify/$1/$2');
    $routes->post('activities/payments/(:num)/reject', 'Activities::reject/$1/$2');
    $routes->get('activities/payments/(:num)/proof', 'Activities::proof/$1/$2');
    // misc. account: deposit / non-deposit items
    $routes->get('misc/items', 'MiscAccount::itemsPage/$1');
    $routes->post('misc/items', 'MiscAccount::saveItem/$1');
    $routes->post('misc/items/(:num)/delete', 'MiscAccount::deleteItem/$1/$2');
    $routes->get('misc/items/(:num)/history', 'MiscAccount::itemHistory/$1/$2');
    $routes->get('misc/opening', 'MiscAccount::openingPage/$1');
    $routes->get('misc/purchase', 'MiscAccount::purchasePage/$1');
    $routes->get('misc/purchase/list', 'MiscAccount::purchaseList/$1');
    $routes->post('misc/purchase', 'MiscAccount::savePurchase/$1');
    $routes->get('misc/purchase/(:num)/bill', 'MiscAccount::bill/$1/$2');
    $routes->post('misc/purchase/(:num)/cancel', 'MiscAccount::cancelPurchase/$1/$2');
    $routes->get('misc/sale', 'MiscAccount::salePage/$1');
    $routes->post('misc/sale', 'MiscAccount::saveSale/$1');
    $routes->get('misc/buyers', 'MiscAccount::buyers/$1');
    $routes->get('misc/sale/(:num)', 'MiscAccount::receipt/$1/$2');
    $routes->post('misc/sale/(:num)/collect', 'MiscAccount::collect/$1/$2');
    $routes->post('misc/sale/(:num)/cancel', 'MiscAccount::cancelSale/$1/$2');
    $routes->get('misc/sales', 'MiscAccount::salesReport/$1');
    $routes->get('misc/sales/list', 'MiscAccount::salesList/$1');
    $routes->get('misc/sales/summary', 'MiscAccount::salesSummary/$1');
    $routes->get('misc/stock', 'MiscAccount::stockReport/$1');
    $routes->get('misc/profit-loss', 'MiscAccount::profitLoss/$1');
    // tools management (inventory)
    $routes->get('inv/locations', 'InvMasters::locations/$1');
    $routes->post('inv/buildings', 'InvMasters::saveBuilding/$1');
    $routes->post('inv/buildings/(:num)/delete', 'InvMasters::deleteBuilding/$1/$2');
    $routes->post('inv/rooms', 'InvMasters::saveRoom/$1');
    $routes->post('inv/rooms/bulk', 'InvMasters::bulkRooms/$1');
    $routes->post('inv/rooms/(:num)/delete', 'InvMasters::deleteRoom/$1/$2');
    $routes->get('inv/items', 'InvMasters::items/$1');
    $routes->post('inv/items', 'InvMasters::saveItem/$1');
    $routes->post('inv/items/(:num)/delete', 'InvMasters::deleteItem/$1/$2');
    $routes->get('inv/vendors', 'InvMasters::vendors/$1');
    $routes->post('inv/vendors', 'InvMasters::saveVendor/$1');
    $routes->post('inv/vendors/(:num)/delete', 'InvMasters::deleteVendor/$1/$2');
    $routes->get('inv/purchases', 'InvPurchases::index/$1');
    $routes->get('inv/purchases/list', 'InvPurchases::list/$1');
    $routes->get('inv/purchases/new', 'InvPurchases::new/$1');
    $routes->post('inv/purchases', 'InvPurchases::save/$1');
    $routes->get('inv/purchases/(:num)', 'InvPurchases::show/$1/$2');
    $routes->get('inv/purchases/(:num)/bill', 'InvPurchases::bill/$1/$2');
    $routes->post('inv/purchases/(:num)/cancel', 'InvPurchases::cancel/$1/$2');
    $routes->get('inv/issue', 'InvStock::issuePage/$1');
    $routes->post('inv/issue', 'InvStock::issue/$1');
    $routes->get('inv/stock', 'InvStock::stock/$1');
    $routes->post('inv/stock/adjust', 'InvStock::adjust/$1');
    $routes->post('inv/stock/transfer', 'InvStock::transfer/$1');
    $routes->get('inv/stock/(:num)/ledger', 'InvStock::ledger/$1/$2');
    $routes->get('inv/issues', 'InvStock::issues/$1');
    $routes->get('inv/issues/list', 'InvStock::issuesList/$1');
    $routes->post('inv/issues/(:num)/act', 'InvStock::issueAct/$1/$2');
    $routes->get('inv/issues/(:num)/history', 'InvStock::issueHistory/$1/$2');
    $routes->get('inv/assets', 'InvAssets::index/$1');
    $routes->get('inv/assets/list', 'InvAssets::list/$1');
    $routes->get('inv/assets/(:num)', 'InvAssets::show/$1/$2');
    $routes->post('inv/assets/act', 'InvAssets::act/$1');
    $routes->post('inv/assets/add', 'InvAssets::addExisting/$1');
    $routes->get('inv/requests', 'InvAssets::requests/$1');
    $routes->get('inv/maintenance', 'InvAssets::maintenance/$1');
    $routes->get('inv/maintenance/list', 'InvAssets::maintenanceList/$1');
    $routes->get('inv/holdings', 'InvReports::holdings/$1');
    $routes->get('inv/holdings/data', 'InvReports::holdingData/$1');
    $routes->get('inv/log', 'InvReports::log/$1');
    $routes->get('inv/log/list', 'InvReports::logList/$1');
    $routes->get('staff-chat', 'StaffChat::index/$1');                                              // staff chat (all groups)
    $routes->get('staff-chat/poll', 'StaffChat::poll/$1');
    $routes->get('staff-chat/older', 'StaffChat::older/$1');
    $routes->post('staff-chat/send', 'StaffChat::send/$1');
    $routes->post('staff-chat/m/(:num)/delete', 'StaffChat::deleteMessage/$1/$2');
    $routes->post('staff-chat/m/(:num)/undo', 'StaffChat::restoreMessage/$1/$2');
    $routes->get('staff-chat/m/(:num)/seen', 'StaffChat::seen/$1/$2');
    $routes->get('staff-chat/file/(:num)', 'StaffChat::file/$1/$2');
    $routes->get('staff-chat/groups', 'StaffChat::groups/$1');
    $routes->post('staff-chat/groups', 'StaffChat::saveGroup/$1');
    $routes->post('staff-chat/groups/(:num)/archive', 'StaffChat::archiveGroup/$1/$2');
    $routes->post('staff-chat/groups/(:num)/delete', 'StaffChat::deleteGroup/$1/$2');
    $routes->get('staff-chat/log', 'StaffChat::log/$1');                                          // every message, delete, undo and group change
    $routes->get('staff-chat/log/list', 'StaffChat::logList/$1');
    $routes->get('tt/groups', 'TimetableGroups::index/$1');                                     // combined periods (PCM / PCB…)
    $routes->post('tt/groups', 'TimetableGroups::save/$1');
    $routes->post('tt/groups/(:num)/delete', 'TimetableGroups::delete/$1/$2');
    $routes->get('tt/groups/(:num)/students', 'TimetableGroups::students/$1/$2');
    $routes->post('tt/groups/(:num)/choices', 'TimetableGroups::saveChoices/$1/$2');
    $routes->get('tt/substitutes', 'TimetableSubs::index/$1');
    $routes->post('tt/leave', 'TimetableSubs::saveLeave/$1');
    $routes->post('tt/leave/(:num)/delete', 'TimetableSubs::deleteLeave/$1/$2');
    $routes->post('tt/substitute', 'TimetableSubs::assign/$1');
    $routes->post('tt/substitute/auto', 'TimetableSubs::auto/$1');
    $routes->get('logins/(:segment)', 'Logins::index/$1/$2');                                       // login management
    $routes->get('logins/(:segment)/data', 'Logins::data/$1/$2');
    $routes->post('logins/(:segment)/reset', 'Logins::reset/$1/$2');
    $routes->post('logins/(:segment)/status', 'Logins::status/$1/$2');
    $routes->post('logins-staff/username', 'Logins::staffUsername/$1');
    $routes->post('logins-staff/slip-reset', 'Logins::slipReset/$1');
    $routes->get('library/books', 'Library::books/$1');                                          // library
    $routes->get('library/books/data', 'Library::booksData/$1');
    $routes->post('library/books', 'Library::saveBook/$1');
    $routes->post('library/books/(:num)/delete', 'Library::deleteBook/$1/$2');
    $routes->get('library/books/(:num)/copies', 'Library::copies/$1/$2');
    $routes->post('library/books/(:num)/copies', 'Library::addCopies/$1/$2');
    $routes->post('library/copies/(:num)', 'Library::copy/$1/$2');
    $routes->get('library/import', 'Library::import/$1');
    $routes->post('library/import', 'Library::importRun/$1');
    $routes->post('library/import/check', 'Library::importRun/$1');
    $routes->get('library/settings', 'Library::settings/$1');
    $routes->post('library/settings', 'Library::saveSettings/$1');
    $routes->get('library/members', 'LibraryDesk::members/$1');
    $routes->get('library/member', 'LibraryDesk::member/$1');
    $routes->get('library/find-copy', 'LibraryDesk::findCopy/$1');
    $routes->get('library/issue', 'LibraryDesk::issue/$1');
    $routes->post('library/issue', 'LibraryDesk::issueSave/$1');
    $routes->get('library/return', 'LibraryDesk::returnPage/$1');
    $routes->get('library/open-issue', 'LibraryDesk::openIssue/$1');
    $routes->post('library/return', 'LibraryDesk::returnSave/$1');
    $routes->get('library/register', 'LibraryDesk::register/$1');
    $routes->get('library/register/data', 'LibraryDesk::registerData/$1');
    $routes->get('library/ebooks', 'Ebooks::index/$1');
    $routes->post('library/ebooks', 'Ebooks::save/$1');
    $routes->post('library/ebooks/(:num)/delete', 'Ebooks::delete/$1/$2');
    $routes->get('library/ebooks/(:num)/read', 'Ebooks::read/$1/$2');
    $routes->get('library/ebooks/(:num)/file', 'Ebooks::file/$1/$2');
    $routes->get('library/ebooks/(:num)/cover', 'Ebooks::cover/$1/$2');
    $routes->get('comm/compose', 'Communication::compose/$1');                                     // communication
    $routes->get('comm/students', 'Communication::searchStudents/$1');
    $routes->post('comm/send', 'Communication::send/$1');
    $routes->get('comm/list/(:segment)', 'Communication::list/$1/$2');
    $routes->get('comm/data', 'Communication::listData/$1');
    $routes->post('comm/bulk', 'Communication::bulk/$1');
    $routes->get('comm/trash', 'Communication::trash/$1');
    $routes->get('comm/message/(:num)', 'Communication::show/$1/$2');
    $routes->get('comm/message/(:num)/recipients', 'Communication::recipients/$1/$2');
    $routes->get('comm/message/(:num)/replies', 'Communication::replies/$1/$2');
    $routes->get('comm/inbox', 'Communication::inbox/$1');
    $routes->get('comm/inbox/data', 'Communication::inboxData/$1');
    $routes->get('comm/file/(:num)', 'Communication::file/$1/$2');
    $routes->get('m/(:segment)', 'Placeholder::index/$1/$2');
});

// Parent / student panel: /s/{slug}/parent
$routes->group('s/(:segment)/staff', ['namespace' => 'App\Controllers\Staff', 'filter' => 'schoolauth:staff'], static function ($routes) {
    $routes->get('/', 'Home::index/$1');                                                              // teacher: my timetable & cover duties
    $routes->get('diary', 'Diary::page/$1');                                                          // class diary: fill my periods
    $routes->get('my-periods/data', 'Diary::data/$1');
    $routes->get('my-periods/form', 'Diary::form/$1');
    $routes->get('my-periods/day', 'Diary::myDay/$1');
    $routes->get('my-periods/calendar/data', 'Diary::myCalendarData/$1');
    $routes->post('my-periods/save', 'Diary::save/$1');
    $routes->post('my-periods/delete', 'Diary::delete/$1');
    $routes->post('attendance/check', 'Attend::check/$1');
    $routes->get('salary-slips', 'SalarySlips::index/$1');                                              // my salary slips (second password)
    $routes->post('salary-slips/setup', 'SalarySlips::setup/$1');
    $routes->post('salary-slips/unlock', 'SalarySlips::unlock/$1');
    $routes->post('salary-slips/lock', 'SalarySlips::lock/$1');
    $routes->post('salary-slips/change', 'SalarySlips::change/$1');
    $routes->get('salary-slips/(:num)', 'SalarySlips::view/$1/$2');
    $routes->get('leave', 'Leave::index/$1');                                                         // my leave: apply, balance, applications
    $routes->post('leave/apply', 'Leave::apply/$1');
    $routes->get('leave/(:num)/doc', 'Leave::doc/$1/$2');                                                 // my leave document
    $routes->post('leave/(:num)/cancel', 'Leave::cancel/$1/$2');                                            // self check-in inside the campus radius
    $routes->get('items', 'Items::index/$1');                                                         // my items (tools management)
    $routes->post('items/issue/(:num)', 'Items::issueAct/$1/$2');
    $routes->post('items/asset/(:num)', 'Items::assetAct/$1/$2');
    $routes->get('chat', 'Chat::index/$1');                                                           // staff chat
    $routes->get('chat/unread', 'Chat::unread/$1');
    $routes->get('chat/poll', 'Chat::poll/$1');
    $routes->get('chat/older', 'Chat::older/$1');
    $routes->post('chat/send', 'Chat::send/$1');
    $routes->post('chat/m/(:num)/delete', 'Chat::deleteMessage/$1/$2');
    $routes->post('chat/m/(:num)/undo', 'Chat::restoreMessage/$1/$2');
    $routes->get('chat/m/(:num)/seen', 'Chat::seen/$1/$2');
    $routes->get('chat/file/(:num)', 'Chat::file/$1/$2');
});
$routes->group('s/(:segment)/parent', ['namespace' => 'App\Controllers\Family', 'filter' => 'schoolauth:family'], static function ($routes) {
    $routes->get('/', 'Home::index/$1');
    $routes->get('child/(:num)', 'Home::child/$1/$2');
    $routes->get('attendance', 'Pages::attendance/$1');
    $routes->get('results', 'Pages::results/$1');
    $routes->get('fees', 'Pages::fees/$1');
    $routes->get('report-card/(t\d|final)', 'Pages::reportCard/$1/$2');                                 // report card opened to parents
    $routes->get('hall-ticket/(:num)', 'Pages::hallTicket/$1/$2');                                     // published exam: download the hall ticket
    $routes->get('activities', 'Activities::index/$1');                                              // optional activity fees: see, pay by UPI
    $routes->post('activities/(:num)/pay', 'Activities::pay/$1/$2');
    $routes->get('transport', 'Pages::transport/$1');
    $routes->get('transport/live', 'Pages::transportLive/$1');
    $routes->get('profile', 'Pages::profile/$1');
    $routes->post('profile', 'Pages::password/$1');
    $routes->get('timetable', 'Timetable::index/$1');                                                // class timetable
    $routes->get('library', 'Library::index/$1');                                                    // library & e-books
    $routes->get('ebook/(:num)', 'Library::read/$1/$2');
    $routes->get('ebook/(:num)/file', 'Library::file/$1/$2');
    $routes->get('ebook/(:num)/cover', 'Library::cover/$1/$2');
    $routes->get('messages/(:segment)', 'Messages::index/$1/$2');                                    // school messages to the family
    $routes->get('message/(:num)', 'Messages::show/$1/$2');
    $routes->post('message/(:num)/reply', 'Messages::reply/$1/$2');
    $routes->get('message-file/(:num)', 'Messages::file/$1/$2');
    $routes->get('m/(:segment)', 'Pages::soon/$1/$2');
});

// Sign in (platform team)
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->get('logout', 'Auth::logout');

// Super admin panel. Every module checks the role's "view" permission;
// create / edit / delete are checked inside the controllers.
$routes->group('super-admin', ['namespace' => 'App\Controllers\SuperAdmin', 'filter' => 'saauth'], static function ($routes) {
    $routes->get('/', 'Dashboard::index', ['filter' => 'saauth:overview']);

    $routes->group('schools', ['filter' => 'saauth:schools'], static function ($routes) {
        $routes->get('/', 'Schools::index');
        $routes->get('new', 'Schools::new');
        $routes->post('/', 'Schools::create');
        $routes->get('quote', 'Schools::quote');
        $routes->get('list', 'Schools::list');                    // JSON billing preview for the form
        $routes->get('(:num)', 'Schools::show/$1');
        $routes->get('(:num)/edit', 'Schools::edit/$1');
        $routes->post('(:num)', 'Schools::update/$1');
        $routes->post('(:num)/status', 'Schools::status/$1');
        $routes->get('(:num)/reprice-preview', 'Schools::repricePreview/$1');   // JSON: unpaid receipts with the form's package
        $routes->post('(:num)/reprice', 'Schools::reprice/$1');                 // re-price unpaid receipts now
        $routes->post('(:num)/modules', 'Schools::modules/$1');
        $routes->post('(:num)/generate', 'Schools::generate/$1');
        $routes->post('(:num)/admins/(:num)/password', 'Schools::adminPassword/$1/$2');   // reset a school admin's password (JSON; shown once)
    });

    $routes->group('sessions', ['filter' => 'saauth:sessions'], static function ($routes) {
        $routes->get('/', 'Sessions::index');
        $routes->post('/', 'Sessions::create');
        $routes->post('(:num)/current', 'Sessions::makeCurrent/$1');
        $routes->post('(:num)/delete', 'Sessions::delete/$1');
    });

    $routes->group('services', ['filter' => 'saauth:services'], static function ($routes) {   // extra services: one-time bills and subscriptions
        $routes->get('/', 'Services::index');
        $routes->get('bills', 'Services::billsList');
        $routes->get('subscriptions', 'Services::subsList');
        $routes->get('new', 'Services::new');
        $routes->post('/', 'Services::create');
        $routes->get('bills/(:num)', 'Services::show/$1');
        $routes->post('bills/(:num)/pay', 'Services::pay/$1');
        $routes->post('bills/(:num)/unpay', 'Services::unpay/$1');
        $routes->post('bills/(:num)/cancel', 'Services::cancel/$1');
        $routes->post('subscriptions/(:num)/(:segment)', 'Services::subAction/$1/$2');
        $routes->post('items', 'Services::saveItem');
    });

    $routes->group('receipts', ['filter' => 'saauth:receipts'], static function ($routes) {
        $routes->get('/', 'Receipts::index');
        $routes->get('list', 'Receipts::list');
        $routes->post('generate', 'Receipts::generate');
        $routes->post('pay-bulk', 'Receipts::payBulk');
        $routes->get('(:num)', 'Receipts::show/$1');
        $routes->post('(:num)/pay', 'Receipts::pay/$1');
        $routes->post('(:num)/unpay', 'Receipts::unpay/$1');
        $routes->post('(:num)/gst', 'Receipts::gst/$1');   // switch an unpaid bill between GST and without GST
    });

    $routes->group('students', ['filter' => 'saauth:students'], static function ($routes) {
        $routes->get('/', 'Students::index');
        $routes->get('list', 'Students::list');
        $routes->get('(:num)', 'Students::show/$1');
    });

    $routes->group('packages', ['filter' => 'saauth:packages'], static function ($routes) {
        $routes->get('/', 'Packages::index');
        $routes->get('new', 'Packages::new');
        $routes->post('/', 'Packages::create');
        $routes->get('(:num)/edit', 'Packages::edit/$1');
        $routes->post('(:num)', 'Packages::update/$1');
        $routes->post('(:num)/toggle', 'Packages::toggle/$1');
    });

    $routes->group('leads', ['filter' => 'saauth:leads'], static function ($routes) {
        $routes->get('/', 'Leads::index');
        $routes->get('list', 'Leads::list');
        $routes->post('/', 'Leads::create');
        $routes->get('(:num)', 'Leads::show/$1');
        $routes->post('(:num)', 'Leads::update/$1');
        $routes->post('(:num)/stage', 'Leads::stage/$1');
        $routes->post('(:num)/note', 'Leads::note/$1');
        $routes->post('(:num)/delete', 'Leads::delete/$1');
    });

    $routes->group('modules', ['filter' => 'saauth:modules'], static function ($routes) {
        $routes->get('/', 'Modules::index');
        $routes->post('/', 'Modules::create');
        $routes->post('mode', 'Modules::mode');
        $routes->post('(:num)/delete', 'Modules::delete/$1');
    });

    $routes->get('settings', 'Settings::index');
    $routes->post('settings', 'Settings::save');
    $routes->get('activity', 'Activity::index');
    $routes->get('activity/list', 'Activity::list');

    $routes->group('users', ['filter' => 'saauth:users'], static function ($routes) {
        $routes->get('/', 'Users::index');
        $routes->get('school-admins', 'Users::schoolAdmins');
        $routes->post('/', 'Users::create');
        $routes->post('(:num)', 'Users::update/$1');
        $routes->post('(:num)/status', 'Users::status/$1');
        $routes->post('roles/(:num)', 'Users::permissions/$1');
    });
});
