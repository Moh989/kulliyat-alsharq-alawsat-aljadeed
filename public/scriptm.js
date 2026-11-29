document.addEventListener('DOMContentLoaded', function () {
    const departments = [
          {
            name: 'الصيدلة',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'احيائي'], minGrade: 85, studyType: ['الصباحية'] }
            ],
            tuition: 6000000
        },
        {
            name: 'طب الاسنان',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'احيائي'], minGrade: 85, studyType: ['الصباحية'] }
            ],
            tuition: 6000000
        },
        
        {
            name: 'اللغة الانكليزية',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'احيائي', 'تطبيقي', 'ادبي'], minGrade: 50, studyType: ['الصباحية', 'المسائية'] },
                { source: 'معهد اعداد المعلمين', branches: ['لغة انكليزية'], minGrade: 50, studyType: ['الصباحية', 'المسائية'] },
                { source: 'خريجي مفوضية الشرطة', branches: ['قبول الدراسة مسائية حصرا في الكلية'], minGrade: 50, studyType: ['المسائية'] }
            ],
            tuition: 1750000
        },
          {
            name: 'تقنيات صناعة الاسنان',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'علمي'], minGrade: 69.5, studyType: ['الصباحية'] }
            ],
            tuition: 2500000
        },
         {
            name: 'هندسة الطب الحياتي',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'علمي', 'تطبيقي'], minGrade: 72.5, studyType: ['الصباحية'] },
                { source: 'الصناعة', branches: ['اجهزة طبية'], minGrade: 74.5, studyType: ['الصباحية'] }
            ],
            tuition: 2000000
        },
        {
            name: 'القانون',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'احيائي', 'تطبيقي', 'ادبي'], minGrade: 64.5, studyType: ['الصباحية'] },
                { source: 'التربية', branches: ['علمي', 'احيائي', 'تطبيقي', 'ادبي'], minGrade: 60.5, studyType: ['المسائية'] },
                { source: 'خريجي مفوضية الشرطة', branches: ['قبول الدراسة مسائية حصرا في الكلية'], minGrade: 60.5, studyType: ['المسائية'] }
            ],
            tuition: 1750000
        },
        {
            name: 'ادارة الاعمال',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'احيائي', 'تطبيقي', 'ادبي'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'التجارة', branches: ['عام', 'ادارة المخازن', 'الاقتصاد', 'الادارة'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'الحاسوب وتقنية المعلومات', branches: ['الادارة الالكترونية'], minGrade: 50, studyType: ['الصباحية'] }
            ],
            tuition: 1750000
        },
        {
            name: 'المحاسبة',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'احيائي', 'تطبيقي', 'ادبي'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'التجارة', branches: ['عام', 'المحاسبة'], minGrade: 50, studyType: ['الصباحية'] }
            ],
            tuition: 1750000
        },
        {
            name: 'تقنيات المختبرات الطبية',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'احيائي'], minGrade: 69.5, studyType: ['الصباحية'] },
                { source: 'التربية', branches: ['علمي', 'احيائي'], minGrade: 64.5, studyType: ['المسائية'] }
            ],
            tuition: 2750000
        },
        {
            name: 'تقنيات التخدير',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'احيائي'], minGrade: 69.5, studyType: ['الصباحية'] },
                { source: 'التربية', branches: ['علمي', 'احيائي'], minGrade: 64.5, studyType: ['المسائية'] }
            ],
            tuition: 3000000
        },
        {
            name: 'تقنيات الاشعة',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'احيائي'], minGrade: 69.5, studyType: ['الصباحية'] },
                { source: 'التربية', branches: ['علمي', 'احيائي'], minGrade: 64.5, studyType: ['المسائية'] }
            ],
            tuition: 2500000
        },
        {
            name: 'هندسة تقنيات الاجهزة الطبية',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'احيائي', 'تطبيقي'], minGrade: 59.5, studyType: ['الصباحية'] },
                { source: 'التربية', branches: ['علمي', 'احيائي', 'تطبيقي'], minGrade: 57.5, studyType: ['المسائية'] },
                { source: 'الصناعة', branches: ['الالكترونيك والسيطرة ( الالكترون )', 'الاجهزة الطبية'], minGrade: 62.5, studyType: ['الصباحية'] },
                { source: 'الصناعة', branches: ['الالكترونيك والسيطرة ( الالكترون )', 'الاجهزة الطبية'], minGrade: 60.5, studyType: ['المسائية'] }
            ],
            tuition: 2500000
        },
        {
            name: 'هندسة تقنيات الحاسوب',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'تطبيقي', 'احيائي'], minGrade: 59.5, studyType: ['الصباحية', 'المسائية'] },
                { source: 'الحاسوب وتقنيات المعلومات', branches: ['تجميع وصيانة الحاسوب', 'شبكات الحاسوب', 'اجهزة الهاتف والحاسوب المحمول', 'خريجي مراكز التدريب المهني الذي تكون مدة الدراسة فيها ثلاثة سنوات والذين ادوا الامتحان الوزاري في الاختصاص المناظر'], minGrade: 59.5, studyType: ['الصباحية', 'المسائية'] },
                { source: 'الصناعة', branches: ['الالكترونيك والسيطرة', 'الاتصالات', 'صيانة الحاسبات', 'كهرباء', 'القوى الكهربائية', 'الاجهزة الطبية', 'تكنولوجيا الاعلام', 'الحاسبات', 'شبكات الحاسوب'], minGrade: 62.5, studyType: ['الصباحية'] },
                { source: 'الصناعة', branches: ['الالكترونيك والسيطرة', 'الاتصالات', 'صيانة الحاسبات', 'كهرباء', 'القوى الكهربائية', 'الاجهزة الطبية', 'تكنولوجيا الاعلام', 'الحاسبات', 'شبكات الحاسوب'], minGrade: 60.5, studyType: ['المسائية'] }
            ],
            tuition: 2250000
        },
        {
            name: 'هندسة تقنيات القدرة الكهربائية',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'تطبيقي'], minGrade: 60, studyType: ['الصباحية'] },
                { source: 'التربية', branches: ['علمي', 'تطبيقي'], minGrade: 58, studyType: ['المسائية'] },
                { source: 'الصناعة', branches: ['كهرباء', 'القوى الكهربائية', 'مكائن كهربائية', 'الالكترونيك والسيطرة', 'ميكاترونيك', 'الاتصالات', 'توليد الطاقة الكهربائية ونقلها', 'الاجهزة الطبية', 'صيانة منظومات الليزر', 'صيانة الحاسوب', 'صيانة المصاعد الكهربائية'], minGrade: 63, studyType: ['الصباحية'] },
                { source: 'الصناعة', branches: ['كهرباء', 'القوى الكهربائية', 'مكائن كهربائية', 'الالكترونيك والسيطرة', 'ميكاترونيك', 'الاتصالات', 'توليد الطاقة الكهربائية ونقلها', 'الاجهزة الطبية', 'صيانة منظومات الليزر', 'صيانة الحاسوب', 'صيانة المصاعد الكهربائية'], minGrade: 61, studyType: ['المسائية'] },
                { source: 'مراكز التدريب المهني', branches: ['خريجي مراكز التدريب المهني الذي تكون مدة الدراسة فيها ثلاثة سنوات والذين ادوا الامتحان الوزاري في الاختصاص المناظر'], minGrade: 60, studyType: ['الصباحية'] },
                { source: 'مراكز التدريب المهني', branches: ['خريجي مراكز التدريب المهني الذي تكون مدة الدراسة فيها ثلاثة سنوات والذين ادوا الامتحان الوزاري في الاختصاص المناظر'], minGrade: 58, studyType: ['المسائية'] }
            ],
            tuition: 2500000
        },
       
        {
            name: 'هندسة تقنيات الليزر والالكترونيات البصرية',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'علمي', 'تطبيقي'], minGrade: 61.5, studyType: ['الصباحية'] },
                { source: 'الصناعة', branches: ['الكترونيك وسيطرة', 'اتصالات', 'صيانة منظومة الليزر', 'كهرباء', 'اجهزة طبية'], minGrade: 64.5, studyType: ['المسائية'] }
            ],
            tuition: 2500000
        },
        {
            name: 'علوم الفيزياء الطبية',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'علمي', 'تطبيقي'], minGrade: 56.5, studyType: ['الصباحية', 'المسائية'] }
            ],
            tuition: 2500000
        },
        {
            name: 'علوم الحياة',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'علمي', 'تطبيقي'], minGrade: 56.5, studyType: ['الصباحية', 'المسائية'] },
                { source: 'معهد معلمين', branches: ['علوم و رياضيات'], minGrade: 50, studyType: ['الصباحية'] }
            ],
            tuition: 2000000
        },
        {
            name: 'الاعلام الرقمي',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'علمي', 'تطبيقي', 'ادبي'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'الصناعة', branches: ['تكنولوجيا الاعلام'], minGrade: 50, studyType: ['الصباحية'] }
            ],
            tuition: 1500000
        },
        {
            name: 'العلوم المالية والمصرفية',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'علمي', 'تطبيقي', 'ادبي'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'التجارة', branches: ['عام', 'المحاسبة'], minGrade: 50, studyType: ['الصباحية'] }
            ],
            tuition: 1750000
        },
        {
            name: 'التربية البدنية وعلوم الرياضة',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'علمي', 'تطبيقي', 'ادبي'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'التجارة', branches: ['عام'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'الزراعة', branches: ['زراعة'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'الحاسوب وتقنية المعلومات', branches: ['الحاسوب وتقنية المعلومات'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'الفنون التطبيقية', branches: ['الفنون التطبيقية'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'معهد اعداد المعلمين', branches: ['معهد اعداد المعلمين'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'معهد السياحة', branches: ['معهد السياحة'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'الصناعة', branches: ['صناعة'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'اعدادية فرع الفنون', branches: ['اعدادية فرع الفنون'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'مراكز التدريب المهني', branches: ['خريجي مراكز التدريب المهني الذي تكون مدة الدراسة فيها ثلاثة سنوات والذين ادوا الامتحان الوزاري في الاختصاص المناظر'], minGrade: 50, studyType: ['الصباحية'] }
            ],
            tuition: 1500000
        },
        {
            name: 'التصميم',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'احيائي', 'تطبيقي', 'ادبي'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'الصناعة', branches: ['كافة الاختصاصات'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'تجارة', branches: ['كافة الاختصاصات'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'زراعة', branches: ['كافة الاختصاصات'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'معهد الفنون الجميلة', branches: ['التصميم', 'خط وزخرفة'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'الفنون التطبيقية', branches: ['تقنيات التصميم والتزيين المعماري', 'تقنيات الخط والزخرفة', 'تقنيات الخزف', 'صناعة الملابس', 'التصميم الطباعي', 'تصميم الاقمشة', 'فن التربية الاسرية', 'فن الديكور'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'معهد الحرف والفنون الشعبية', branches: ['معهد الحرف والفنون الشعبية'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'اعدادية / فرع فنون', branches: ['اعدادية / فرع فنون'], minGrade: 50, studyType: ['الصباحية'] }
            ],
            tuition: 1500000
        },
        {
            name: 'هندسة تقنيات الامن السبيراني والحوسبة السحابية',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'احيائي', 'تطبيقي'], minGrade: 59.5, studyType: ['الصباحية'] },
                { source: 'التربية', branches: ['علمي', 'احيائي', 'تطبيقي'], minGrade: 57.5, studyType: ['المسائية'] },
                { source: 'الصناعة', branches: ['الكترونيك و سيطرة الكترون', 'حاسبات', 'شبكات الحاسوب'], minGrade: 62.5, studyType: ['الصباحية'] },
                { source: 'الصناعة', branches: ['الكترونيك و سيطرة الكترون', 'حاسبات', 'شبكات الحاسوب'], minGrade: 60.5, studyType: ['المسائية'] },
                { source: 'الحاسوب وتقنية المعلومات', branches: ['تجميع وصيانة الحاسوب', 'شبكات الحاسوب', 'اجهزة الهاتف والحاسوب المحمول'], minGrade: 59.5, studyType: ['الصباحية', 'المسائية'] }
            ],
            tuition: 2250000
        },
      
        {
            name: 'هندسة تقنيات البناء والانشاءات',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'تطبيقي'], minGrade: 59.5, studyType: ['الصباحية'] },
                { source: 'الصناعة', branches: ['بناء', 'الرسم الهندسي'], minGrade: 62.5, studyType: ['الصباحية'] }
            ],
            tuition: 2500000
        },
        {
            name: 'علوم الأدلة الجنائية',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'علمي', 'تطبيقي'], minGrade: 56.5, studyType: ['الصباحية'] }
            ],
            tuition: 2500000
        },
        {
            name: 'الكيمياء الحياتية',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'علمي', 'تطبيقي'], minGrade: 56.5, studyType: ['الصباحية'] }
            ],
            tuition: 2000000
        },
        {
            name: 'هندسة تقنيات الوقود والطاقة',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'تطبيقي', 'علمي'], minGrade: 59.5, studyType: ['الصباحية'] },
                { source: 'الصناعة', branches: ['ميكانيك', 'تكييف الهواء والتثليج', 'تكرير النفط ومعالجة الغاز', 'صناعات بيتروكيماوية'], minGrade: 62.5, studyType: ['الصباحية'] }
            ],
            tuition: 2000000
        },
        {
            name: 'هندسة الامن السيبراني',
            eligibleSources: [
                { source: 'الصناعة', branches: ['الكترونيك و سيطرة الكترون', 'اتصالات', 'قوى كهربائية', 'كهرباء'], minGrade: 64.5, studyType: ['الصباحية'] },
                { source: 'التربية', branches: ['علمي', 'احيائي', 'تطبيقي'], minGrade: 63.5, studyType: ['الصباحية'] },
                { source: 'الحاسوب وتقنية المعلومات', branches: ['تجميع وصيانة الحاسوب', 'شبكات الحاسوب', 'اجهزة الهاتف والحاسوب المحمول'], minGrade: 64.5, studyType: ['الصباحية'] }
            ],
            tuition: 2500000
        },
        {
            name: 'تربية رياضيات',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'تطبيقي', 'علمي'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'معهد اعداد المعلمين', branches: ['علوم رياضيات', 'العلوم'], minGrade: 50, studyType: ['الصباحية'] }
            ],
            tuition: 1750000
        },
        {
            name: 'الإدارة الصحية',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'احيائي', 'تطبيقي', 'ادبي'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'التجارة', branches: ['عام', 'ادارة المخازن', 'الاقتصاد', 'الادارة'], minGrade: 50, studyType: ['الصباحية'] },
                { source: 'الحاسوب وتقنية المعلومات', branches: ['الادارة الالكترونية'], minGrade: 50, studyType: ['الصباحية'] }
            ],
            tuition: 1750000
        },
        {
            name: 'التمريض',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'علمي'], minGrade: 69.5, studyType: ['الصباحية'] },
                { source: 'اعدادية التمريض', branches: ['تمريض (قابلة وتوليد)'], minGrade: 69.5, studyType: ['الصباحية'] }
            ],
            tuition: 2500000
        },
        {
            name: 'تقنيات التجميل بالليزر',
            eligibleSources: [
                { source: 'التربية', branches: ['علمي', 'احيائي'], minGrade: 69.5, studyType: ['الصباحية'] }
            ],
            tuition: 2500000
        },
        {
            name: 'تقنيات البصريات',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'علمي', 'تطبيقي'], minGrade: 69.5, studyType: ['الصباحية'] }
            ],
            tuition: 2500000
        },
        {
            name: 'تقنيات صحة المجتمع',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'علمي'], minGrade: 69.5, studyType: ['الصباحية'] }
            ],
            tuition: 2000000
        },
        {
            name: 'هندسة تقنيات ميكانيك القوى',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'علمي', 'تطبيقي'], minGrade: 59.5, studyType: ['الصباحية'] },
                { source: 'الصناعة', branches: [
                    'تكنولوجيا صناعية', 'ميكاترونكس سيارات', 'خزف وزجاج', 'معالجة المياه وشبكاته', 'طباعة', 'النسيج', 'تكييف الهواء', 
                    'سيارات', 'نجارة', 'لحام وتشكيل معادن', 'صيانة المصاعد الكهربائية', 'مكننة زراعية', 'ميكانيك', 'أدوات', 
                    'تجميع مكائن', 'تشغيل', 'خراطة', 'قاطرات', 'قوى', 'فريزة', 'محركات', 'تدفئة', 'معادن', 'مكائن ومعدات', 
                    'مضخات', 'توربينات', 'انتاج', 'تبريد وتكييف', 'نماذج', 'غزل', 'تكنولوجيا سباكة'
                ], minGrade: 62.5, studyType: ['الصباحية'] },
                { source: 'مراكز التدريب المهني', branches: ['خريجي مراكز التدريب المهني الذي تكون مدة الدراسة فيها ثلاثة سنوات والذين ادوا الامتحان الوزاري في الاختصاص المناظر'], minGrade: 59.5, studyType: ['الصباحية'] }
            ],
            tuition: 2000000
        },
        {
            name: 'علم النفس السريري',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'علمي', 'تطبيقي', 'ادبي', 'اعدادية فرع الفنون'], minGrade: 50, studyType: ['الصباحية'] }
            ],
            tuition: 2000000
        },
      
        {
            name: 'علوم الذكاء الصناعي',
            eligibleSources: [
                { source: 'التربية', branches: ['احيائي', 'تطبيقي', 'علمي'], minGrade: 59.5, studyType: ['الصباحية'] },
                { source: 'الصناعة', branches: ['الكترونيك وسيطرة ( الالكترون )', 'الحاسبات', 'شبكات الحاسوب'], minGrade: 62.5, studyType: ['الصباحية'] },
                { source: 'الحاسوب وتقنية المعلومات', branches: ['تجميع وصيانة الحاسوب', 'شبكات الحاسوب', 'اجهزة الهاتف والحاسوب المحمول'], minGrade: 59.5, studyType: ['الصباحية'] }
            ],
            tuition: 2000000
        }
    ];

    const inputSourceSelect = document.getElementById('inputSource');
    const branchSelect = document.getElementById('branch');

    inputSourceSelect.addEventListener('change', function () {
        const selectedSource = this.value;
        const branches = new Set();

        departments.forEach(department => {
            department.eligibleSources.forEach(sourceInfo => {
                if (sourceInfo.source === selectedSource) {
                    sourceInfo.branches.forEach(branch => {
                        branches.add(branch);
                    });
                }
            });
        });

        branchSelect.innerHTML = '<option value="">اختر</option>';
        branches.forEach(branch => {
            const option = document.createElement('option');
            option.value = branch;
            option.textContent = branch;
            branchSelect.appendChild(option);
        });
    });

    document.getElementById('eligibilityForm').addEventListener('submit', function (event) {
        event.preventDefault();

        const grade = parseFloat(document.getElementById('grade').value);
        const inputSource = document.getElementById('inputSource').value;
        const branch = document.getElementById('branch').value.trim();

        if (isNaN(grade) || grade < 0 || grade > 100) {
            alert('الرجاء إدخال معدل دراسي صالح.');
            return;
        }

        let resultText = '';

        departments.forEach(department => {
            department.eligibleSources.forEach(sourceInfo => {
                if (sourceInfo.source === inputSource && sourceInfo.branches.includes(branch) && grade >= sourceInfo.minGrade) {
                    const eligibleStudyTypes = sourceInfo.studyType.filter(studyType => {
                        return (studyType === 'الصباحية' && grade >= sourceInfo.minGrade) || (studyType === 'المسائية' && grade >= sourceInfo.minGrade);
                    });
                  
                    if (eligibleStudyTypes.length > 0) {
                        resultText += `
                            <div class="card animated-card">
                                <div class="card-header">${department.name}</div>
                                <div class="card-body">
                                    <p>أنت مؤهل لدراسة ${department.name} للدراسة: ${eligibleStudyTypes.join(', ')}</p>
                                    <p>الأجور الدراسية: ${department.tuition}</p>
                                </div>
                                <div class="card-footer">
                                     سارع بالحضور والتسجيل في الكلية قبل نفاذ المقاعد
                                </div>
                            </div>`;
                    }
                }
            });
        });

        if (resultText === '') {
            resultText = '<p>عذراً، أنت غير مؤهل لأي قسم بناءً على المعلومات المقدمة.</p>';
        }

        document.getElementById('result').innerHTML = resultText;
    });
});
