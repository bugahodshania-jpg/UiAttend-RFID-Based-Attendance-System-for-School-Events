<?php

function csuCollegeCatalog() {
    return [
        'CEIT' => [
            'name' => 'College of Engineering and Information Technology',
            'programs' => [
                ['code' => 'BSIT', 'name' => 'Bachelor of Science in Information Technology'],
                ['code' => 'BSCpE', 'name' => 'Bachelor of Science in Computer Engineering'],
                ['code' => 'BSEE', 'name' => 'Bachelor of Science in Electrical Engineering'],
            ],
        ],
        'CITTE' => [
            'name' => 'College of Industrial Technology and Teacher Education',
            'programs' => [
                ['code' => 'BSIndT-ADT', 'name' => 'Architectural Drafting Technology', 'group' => 'Bachelor of Science in Industrial Technology (BSIndT)'],
                ['code' => 'BSIndT-AUTO', 'name' => 'Automotive Technology', 'group' => 'Bachelor of Science in Industrial Technology (BSIndT)'],
                ['code' => 'BSIndT-CCT', 'name' => 'Civil and Construction Technology', 'group' => 'Bachelor of Science in Industrial Technology (BSIndT)'],
                ['code' => 'BSIndT-ELEC', 'name' => 'Electrical Technology', 'group' => 'Bachelor of Science in Industrial Technology (BSIndT)'],
                ['code' => 'BSIndT-ELX', 'name' => 'Electronics Technology', 'group' => 'Bachelor of Science in Industrial Technology (BSIndT)'],
                ['code' => 'BSIndT-FPS', 'name' => 'Food Preparation and Services Management Technology', 'group' => 'Bachelor of Science in Industrial Technology (BSIndT)'],
                ['code' => 'BSIndT-GFD', 'name' => 'Garments, Fashion and Design Technology', 'group' => 'Bachelor of Science in Industrial Technology (BSIndT)'],
                ['code' => 'BSIndT-WELD', 'name' => 'Welding and Fabrication Technology', 'group' => 'Bachelor of Science in Industrial Technology (BSIndT)'],
                ['code' => 'BTVTEd-ADT', 'name' => 'Architectural Drafting', 'group' => 'Bachelor of Technical-Vocational Teacher Education (BTVTEd)'],
                ['code' => 'BTVTEd-AUTO', 'name' => 'Automotive Technology', 'group' => 'Bachelor of Technical-Vocational Teacher Education (BTVTEd)'],
                ['code' => 'BTVTEd-CCT', 'name' => 'Civil and Construction Technology', 'group' => 'Bachelor of Technical-Vocational Teacher Education (BTVTEd)'],
                ['code' => 'BTVTEd-ELEC', 'name' => 'Electrical Technology', 'group' => 'Bachelor of Technical-Vocational Teacher Education (BTVTEd)'],
                ['code' => 'BTVTEd-ELX', 'name' => 'Electronics Technology', 'group' => 'Bachelor of Technical-Vocational Teacher Education (BTVTEd)'],
                ['code' => 'BTVTEd-FSM', 'name' => 'Food Service Management', 'group' => 'Bachelor of Technical-Vocational Teacher Education (BTVTEd)'],
                ['code' => 'BTVTEd-GFD', 'name' => 'Garments, Fashion and Design', 'group' => 'Bachelor of Technical-Vocational Teacher Education (BTVTEd)'],
                ['code' => 'BTVTEd-WELD', 'name' => 'Welding and Fabrication Technology', 'group' => 'Bachelor of Technical-Vocational Teacher Education (BTVTEd)'],
                ['code' => 'BTLEd-HE', 'name' => 'Home Economics', 'group' => 'Bachelor of Technology and Livelihood Education (BTLEd)'],
                ['code' => 'BTLEd-IA', 'name' => 'Industrial Arts', 'group' => 'Bachelor of Technology and Livelihood Education (BTLEd)'],
            ],
        ],
        'CTHM' => [
            'name' => 'College of Tourism and Hospitality Management',
            'programs' => [
                ['code' => 'BSHM', 'name' => 'Bachelor of Science in Hospitality Management'],
                ['code' => 'BSTM', 'name' => 'Bachelor of Science in Tourism Management'],
                ['code' => 'BSFBSM', 'name' => 'Bachelor of Science in Food and Beverage Service Management'],
            ],
        ],
        'CBA' => [
            'name' => 'College of Business and Accountancy',
            'programs' => [
                ['code' => 'BSA', 'name' => 'Bachelor of Science in Accountancy'],
                ['code' => 'BSMA', 'name' => 'Bachelor of Science in Management Accounting'],
                ['code' => 'BSOA', 'name' => 'Bachelor of Science in Office Administration'],
                ['code' => 'BSBA', 'name' => 'Bachelor of Science in Business Administration'],
                ['code' => 'BSEntrep', 'name' => 'Bachelor of Science in Entrepreneurship'],
            ],
        ],
        'GRAD' => [
            'name' => 'Graduate Program',
            'programs' => [
                ['code' => 'MAEd', 'name' => 'Master of Arts in Education, Major in Educational Management'],
            ],
        ],
    ];
}

function csuProgramByCode($code) {
    foreach (csuCollegeCatalog() as $college) {
        foreach ($college['programs'] as $program) {
            if (strcasecmp($program['code'], (string)$code) === 0) {
                return $program;
            }
        }
    }
    return null;
}

function csuProgramBelongsToCollege($code, $collegeCode) {
    $catalog = csuCollegeCatalog();
    if (!isset($catalog[$collegeCode])) {
        return false;
    }
    foreach ($catalog[$collegeCode]['programs'] as $program) {
        if (strcasecmp($program['code'], (string)$code) === 0) {
            return true;
        }
    }
    return false;
}
