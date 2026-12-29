<?php
if (!function_exists('rmgPrivacyDefaultSettings')) {
function rmgPrivacyDefaultSettings() {
    $t = function($ar, $en) { return array('ar'=>$ar, 'en'=>$en); };
    $item = function($icon, $tone, $titleAr, $titleEn, $descAr, $descEn) use ($t) {
        static $itemOrder = 0; $itemOrder++; return array('enabled'=>1, 'order'=>$itemOrder, 'allowed_ranks'=>'', 'icon'=>$icon, 'tone'=>$tone, 'title'=>$t($titleAr,$titleEn), 'desc'=>$t($descAr,$descEn), 'image'=>'', 'image_ar'=>'', 'image_en'=>'', 'icon_size'=>18);
    };
    $step = function($num, $titleAr, $titleEn, $descAr, $descEn, $label) use ($t) {
        static $stepOrder = 0; $stepOrder++; return array('enabled'=>1, 'order'=>$stepOrder, 'allowed_ranks'=>'', 'num'=>$num, 'title'=>$t($titleAr,$titleEn), 'desc'=>$t($descAr,$descEn), 'img_label'=>$label, 'image_ar'=>'', 'image_en'=>'', 'image_fit'=>'contain');
    };
    $menus = array(
        'privacy'=>array('enabled'=>1,'label'=>'سياسة الخصوصية','short_label'=>'الخصوصية','icon'=>'fa-shield-halved','position'=>'end','target'=>'boom:panel/news','pin_top'=>0,'desktop'=>1,'mobile'=>1,'icon_color'=>'#6d28d9','icon_size'=>19,'visible_ranks'=>'','allowed_ranks'=>'','topic_enabled'=>1,'topic_ranks'=>'','order'=>3),
        'contact'=>array('enabled'=>1,'label'=>'اتصل بنا','short_label'=>'اتصل بنا','icon'=>'fa-headset','position'=>'end','target'=>'boom:panel/news','pin_top'=>0,'desktop'=>1,'mobile'=>1,'icon_color'=>'#059669','icon_size'=>19,'visible_ranks'=>'','allowed_ranks'=>'','topic_enabled'=>0,'topic_ranks'=>'','order'=>4),
        'child'=>array('enabled'=>1,'label'=>'سلامة الأطفال','short_label'=>'سلامة الأطفال','icon'=>'fa-shield-heart','position'=>'end','target'=>'boom:panel/news','pin_top'=>0,'desktop'=>1,'mobile'=>1,'icon_color'=>'#0284c7','icon_size'=>19,'visible_ranks'=>'','allowed_ranks'=>'','topic_enabled'=>1,'topic_ranks'=>'','order'=>5),
        'delete'=>array('enabled'=>1,'label'=>'حذف الحساب','short_label'=>'حذف الحساب','icon'=>'fa-user-xmark','position'=>'end','target'=>'boom:panel/news','pin_top'=>0,'desktop'=>1,'mobile'=>1,'icon_color'=>'#e11d48','icon_size'=>19,'visible_ranks'=>'','allowed_ranks'=>'','topic_enabled'=>1,'topic_ranks'=>'','order'=>6)
    );
    $policySections = array(
        array('enabled'=>1,'order'=>1,'allowed_ranks'=>'','heading'=>$t('قواعد المجتمع','Community Rules'),'items'=>array(
            $item('ban','sq-rose','محتوى ممنوع','Prohibited Content','الكراهية والتهديد والتحرش والمحتوى الجنسي وأي محتوى غير قانوني.','Hate speech, threats, harassment, sexual content, and any illegal material.'),
            $item('shield','sq-violet','الإشراف','Moderation','نراجع المحتوى آلياً وبشرياً، وقد نحذفه أو نقيّد الحساب المخالف.','We review content automatically and manually, and may remove or restrict violating accounts.'),
            $item('flag','sq-amber','الإبلاغ','Reporting','استخدم زر «إبلاغ» داخل التطبيق، وسنراجع البلاغ بسرعة.','Use the Report button inside the app, and we will review it promptly.'),
            $item('userBlock','sq-sky','الحظر','Blocking','احظر أي عضو لإيقاف تواصله معك.','Block any member to stop them from contacting you.')
        )),
        array('enabled'=>1,'order'=>2,'allowed_ranks'=>'','heading'=>$t('البيانات التي نعالجها','Data We Process'),'items'=>array(
            $item('idCard','sq-indigo','الحساب','Account','اسم المستخدم والصورة ومعلومات التسجيل.','Username, profile photo, and registration info.'),
            $item('chat','sq-sky','المحتوى','Content','الرسائل والمنشورات والوسائط والبلاغات.','Messages, posts, media, and reports.'),
            $item('phone','sq-teal','بيانات تقنية','Technical Data','عنوان IP ومعلومات الجهاز وسجلات الأمان.','IP address, device details, and security logs.'),
            $item('camera','sq-amber','الأذونات','Permissions','الكاميرا والميكروفون والصور، فقط عند استخدام ميزة تحتاجها.','Camera, microphone, and photos, only when using a feature that needs them.')
        )),
        array('enabled'=>1,'order'=>3,'allowed_ranks'=>'','heading'=>$t('الاستخدام والمشاركة','Use & Sharing'),'items'=>array(
            $item('gears','sq-violet','تشغيل الخدمة','Service Operation','تسجيل الدخول والدردشة والملف الشخصي والدعم الفني.','Login, chat, profile management, and technical support.'),
            $item('userShield','sq-emerald','الحماية','Protection','مكافحة الاحتيال والإزعاج والتحقيق في البلاغات.','Anti-fraud, anti-spam, and investigating reports.'),
            $item('server','sq-teal','مزودو الخدمة','Service Providers','الاستضافة والأمان فقط، وبالقدر اللازم.','Hosting and security only, strictly as needed.'),
            $item('handStop','sq-rose','لا نبيع بياناتك','We Do Not Sell Data','لا نبيع بياناتك الشخصية لأي جهة.','We never sell your personal data to any third party.'),
            $item('scale','sq-slate','المتطلبات القانونية','Legal Requirements','نكشف معلومات محددة فقط بطلب قانوني أو لحماية المستخدمين.','We disclose specific information only upon legal request or to protect users.')
        )),
        array('enabled'=>1,'order'=>4,'allowed_ranks'=>'','heading'=>$t('الأمان والاحتفاظ','Security & Retention'),'items'=>array(
            $item('lock','sq-emerald','حماية البيانات','Data Protection','تشفير الاتصال ووسائل حماية تقنية وتنظيمية.','Encrypted connection and technical and organizational safeguards.'),
            $item('clock','sq-sky','مدة الاحتفاظ','Retention Period','نحتفظ بالبيانات للمدة اللازمة فقط، ثم نحذفها.','We retain data only as long as necessary, then delete it.')
        ),'alert'=>$t('أي محتوى يستغل الأطفال أو يسيء إليهم محظور تماماً، وقد يُبلّغ عنه للجهات المختصة.','Any content that exploits or abuses children is strictly prohibited and may be reported to authorities.'))
    );
    return array(
        'privacy_inbox'=>array(),
        'privacy_inbox_migrated'=>0,
        'privacy_menus'=>$menus,
        'privacy_module'=>array(
            'enabled'=>1,'show_update_date'=>1,'last_updated'=>'12 أغسطس 2026','last_updated_en'=>'August 12, 2026','default_language'=>'ar','auto_english'=>1,
            'pages'=>array(
                'privacy'=>array('enabled'=>1,'allowed_ranks'=>'','title'=>$t('سياسة الخصوصية','Privacy Policy'),'badge_text'=>$t('سياسة الحقوق والخصوصية','Privacy & Safety'),'intro'=>$t('نوضح هنا ما نجمعه من بيانات، ولماذا نجمعه، وكيف نحميه، وما الخيارات المتاحة لك.','We explain what data we collect, why we collect it, how we protect it, and the choices available to you.'),'sections'=>$policySections,'rights_enabled'=>1,'rights_heading'=>$t('حقوقك','Your Rights'),'rights_links'=>array(
                    array('enabled'=>1,'order'=>1,'allowed_ranks'=>'','route'=>'delete','icon'=>'userX','tone'=>'sq-rose','title'=>$t('حذف الحساب','Delete Account'),'desc'=>$t('اطلب حذف حسابك وبياناته من خلال نظام الشات.','Request account and data deletion through the chat system.')),
                    array('enabled'=>1,'order'=>2,'allowed_ranks'=>'','route'=>'child','icon'=>'heartShield','tone'=>'sq-sky','title'=>$t('سلامة الأطفال','Child Safety'),'desc'=>$t('معاييرنا وطريقة الإبلاغ.','Our standards and how to report.')),
                    array('enabled'=>1,'order'=>3,'allowed_ranks'=>'','route'=>'contact','icon'=>'headset','tone'=>'sq-emerald','title'=>$t('اتصل بنا','Contact Us'),'desc'=>$t('أرسل لنا رسالة من داخل التطبيق.','Send us a message from inside the app.'))
                )),
                'contact'=>array('enabled'=>1,'allowed_ranks'=>'','title'=>$t('اتصل بنا','Contact Us'),'badge_text'=>$t('تواصل معنا','Contact Us'),'intro'=>$t('لديك سؤال أو مشكلة؟ اكتب رسالتك وستصل إلى إدارة الشات في قائمة «إدارة الاتصالات» داخل لوحة الإدارة.','Have a question or issue? Send a message and it will appear in Contact Management in the chat admin panel.'),'info_heading'=>$t('بياناتك','Your Details'),'name_label'=>$t('الاسم / اسم المستخدم','Name / Username'),'email_label'=>$t('البريد الإلكتروني','Email Address'),'message_heading'=>$t('رسالة','Message'),'message_placeholder'=>$t('اكتب رسالتك هنا...','Write your message here...'),'send_button'=>$t('إرسال','Send'),'footer_note'=>$t('تُحفظ رسالتك في إدارة الاتصالات، وتظهر للإدارة بيانات حسابك للرد عليك.','Your message is saved in Contact Management with your account details for the team to respond.'),'support_email'=>'','success'=>$t('تم حفظ رسالتك بنجاح في صندوق إدارة الاتصالات.','Your message has been saved successfully in the contact inbox.'),'error'=>$t('تعذر حفظ الرسالة في صندوق إدارة الاتصالات. حاول مرة أخرى لاحقاً.','The message could not be saved to Contact Management. Please try again later.'),'empty_error'=>$t('يرجى كتابة نص الرسالة أولاً.','Please write your message first.')),
                'child'=>array('enabled'=>1,'allowed_ranks'=>'','title'=>$t('سلامة الأطفال','Child Safety'),'badge_text'=>$t('CSAE','CSAE'),'intro'=>$t('نطبّق سياسة عدم تسامح مطلق مع أي محتوى أو سلوك يتضمن الاعتداء الجنسي على الأطفال أو استغلالهم.','We enforce a zero-tolerance policy against any content or behavior involving child sexual abuse or exploitation.'),'rules_heading'=>$t('ما نطبّقه','What We Enforce'),'rules'=>array(
                    $item('ban','sq-rose','محظور تماماً','Strictly Prohibited','نشر أو مشاركة أو ترويج أي مواد تستغل الأطفال.','Publishing, sharing, or promoting any material exploiting children.'),
                    $item('userSlash','sq-amber','حظر دائم','Permanent Ban','المخالفة المؤكدة تعني حظر الحساب فوراً وبشكل دائم.','Confirmed violations result in immediate and permanent account termination.'),
                    $item('buildingShield','sq-sky','إبلاغ الجهات المختصة','Reporting to Authorities','نبلّغ عن المحتوى أو السلوك المشتبه به وفق القانون.','We report suspected content or behavior in accordance with the law.')
                ),'steps_heading'=>$t('كيف تبلّغ','How to Report'),'steps'=>array(
                    $step(1,'افتح الخيارات','Open Options','اضغط على أيقونة الخيارات بجانب الرسالة أو العضو.','Tap the options icon next to the message or member.','Report 1'),
                    $step(2,'اختر «إبلاغ»','Select Report','من القائمة اختر الإبلاغ عن المحتوى.','From the menu, select reporting the content.','Report 2'),
                    $step(3,'حدّد السبب وأرسل','Choose Reason & Send','اختر سبب البلاغ ثم اضغط «إبلاغ».','Select the report reason and tap Report.','Report 3')
                ),'contact_heading'=>$t('تواصل معنا','Contact Us'),'contact_title'=>$t('سلامة الأطفال','Child Safety'),'contact_desc'=>$t('للبلاغات العاجلة المتعلقة بالأطفال.','For urgent reports concerning children.')),
                'delete'=>array('enabled'=>1,'allowed_ranks'=>'','title'=>$t('حذف الحساب','Delete Account'),'badge_text'=>$t('حذف الحساب','Delete Account'),'intro'=>$t('يمكنك حذف حسابك وبياناته من داخل التطبيق في أي وقت، سواء كان حساب زائر أو حساباً مسجلاً.','You can request deletion of your account and data inside the app, whether it is a guest or registered account.'),'button_label'=>$t('فتح تعليمات حذف الحساب','View Account Deletion Steps'),'button_note'=>$t('يتم تنفيذ الحذف من نظام الحساب الأصلي في الشات.','Deletion is completed by the chat system’s native account controls.'),'warning_text'=>$t('الحساب الذي يتم حذفه وبياناته قد لا يمكن استرجاعها بعد انتهاء مهلة التراجع التي يحددها نظام الشات.','A deleted account and its data may not be recoverable after the chat system’s grace period ends.'),'steps_heading'=>$t('أو من الملف الشخصي','Or From Profile'),'steps_badge'=>$t('4 خطوات','4 Steps'),'steps'=>array(
                    $step(1,'افتح قائمة حسابك','Open Account Menu','اضغط على صورتك أعلى الشاشة.','Tap on your profile avatar at the top of the screen.','Step 1'),
                    $step(2,'تحرير الملف الشخصي','Edit Profile','اختر «تحرير الملف الشخصي» من القائمة.','Choose Edit Profile from the menu.','Step 2'),
                    $step(3,'حذف العضوية','Delete Membership','من تبويب «الحساب» اضغط «حذف عضوية».','From the Account tab, tap Delete Membership.','Step 3'),
                    $step(4,'أكّد الطلب','Confirm Request','أدخل كلمة المرور ثم اضغط «حذف» للتأكيد.','Enter your password then tap Delete to confirm.','Step 4')
                ),'modal'=>array('title'=>$t('حذف العضو','Delete Member'),'sub'=>$t('حذف عضوية','Delete Membership'),'desc'=>$t('سيتم تأكيد طلب الحذف من خلال شاشة الحساب الأصلية في الشات، وفق مهلة التراجع التي يحددها النظام.','Confirm deletion through the chat’s native account screen, subject to the system’s grace period.'),'pass_label'=>$t('كلمة المرور','Password'),'cancel'=>$t('إلغاء','Cancel'),'confirm'=>$t('حذف','Delete'))),
            ),
            'design'=>array('background'=>'#f4f5fa','surface'=>'#ffffff','text'=>'#181a24','muted'=>'#686d82','accent'=>'#6d28d9','max_width'=>740,'mobile_width'=>480,'radius'=>14,'icon_box'=>36,'page_padding'=>16,'section_gap'=>16,'body_size'=>13,'title_size'=>18,'heading_size'=>14,'line_height'=>1.6,'step_image_max_height'=>360,'animation_ms'=>220,'animation_enabled'=>1,'font'=>'Almarai')
        )
    );
}}
