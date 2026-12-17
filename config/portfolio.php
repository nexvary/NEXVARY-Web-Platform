<?php

return [
    'types' => [
        'site' => ['Homepage', 'الرئيسية', 'specialties sections accent lab reactor logo portrait cv dossier limit'],
        'about' => ['About Me', 'نبذة عني', 'experience skills interests entrepreneurship vision'],
        'timeline' => ['Timeline', 'المسيرة المهنية', 'date organization'],
        'areas' => ['Research', 'الأبحاث', ''],
        'research' => ['Publications', 'المنشورات', 'authors category subfields keywords date doi zenodo orcid journal publisher type publication review license version citation abstract methodology findings limitations references pdf extra'],
        'projects' => ['Projects', 'المشروعات', 'owner contribution category problem solution technology start date version stage results impact github demo download documentation video gallery related'],
        'achievements' => ['Achievements & Recognition', 'الإنجازات والتكريم', 'organization type date expiry reviewed certificate verification evidence related'],
        'profiles' => ['Profiles & IDs', 'الحسابات والمعرّفات', 'identifier membership'],
        'portfolio' => ['Private portfolios', 'ملفات التقديم الخاصة', 'selection'],
    ],
    'options' => [
        'publication' => ['Draft', 'Preprint', 'Submitted', 'Published', 'Withdrawn', 'Archived'],
        'review' => ['Not assessed', 'Under Review', 'Peer Reviewed'],
        'stage' => ['Concept', 'Research', 'Prototype', 'Development', 'Internal Testing', 'Beta', 'Production', 'Archived'],
        'verification' => ['Self-Declared', 'Documented', 'External Verification Available', 'Independently Verified', 'Expired', 'Revoked'],
    ],
    'urls' => explode(' ', 'url zenodo journal github demo download documentation video'),
    'files' => explode(' ', 'cover lab logo portrait cv dossier pdf extra evidence'),
    'reasons' => ['Research Collaboration' => 'تعاون بحثي', 'Technology Partnership' => 'شراكة تقنية', 'Business Opportunity' => 'فرصة عمل', 'Academic Invitation' => 'دعوة أكاديمية', 'Media Inquiry' => 'استفسار إعلامي', 'General Inquiry' => 'استفسار عام'],
];
