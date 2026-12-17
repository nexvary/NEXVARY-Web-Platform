<?php

return [
    'types' => [
        'site' => ['Homepage', 'الرئيسية', 'specialties hero_order sections accent lab reactor logo portrait cv dossier limit menu nav_home nav_about nav_research nav_projects nav_publications nav_achievements nav_profiles nav_contact lighting lab_visibility reactor_visibility person_visibility footer_title footer_text contact_label brand research_heading projects_heading research_text projects_text'],
        'about' => ['About Me', 'نبذة عني', 'experience skills interests entrepreneurship vision'],
        'credentials' => ['Credential categories', 'تصنيفات الإنجازات', ''],
        'categories' => ['Project categories', 'تصنيفات المشروعات', ''],
        'timeline' => ['Timeline', 'المسيرة المهنية', 'date organization'],
        'areas' => ['Research', 'الأبحاث', ''],
        'research' => ['Publications', 'المنشورات', 'authors category subfields keywords date doi zenodo orcid journal publisher type publication review license version citation abstract methodology findings limitations references pdf extra'],
        'projects' => ['Projects', 'المشروعات', 'owner contribution category problem solution technology start date version stage results impact github demo download documentation video clip attachment file_kind role_proof gallery related'],
        'achievements' => ['Achievements & Recognition', 'الإنجازات والتكريم', 'organization type credential venue role date expiry reviewed certificate verification evidence related'],
        'profiles' => ['Profiles & IDs', 'الحسابات والمعرّفات', 'identifier membership'],
        'portfolio' => ['Private portfolios', 'ملفات التقديم الخاصة', 'program selection'],
    ],
    'orders' => [
        'menu' => ['home', 'about', 'research', 'projects', 'publications', 'contact', 'achievements', 'profiles'],
        'hero_order' => ['title', 'summary', 'specialties'],
        'sections' => ['about', 'areas', 'projects', 'research', 'achievements', 'profiles'],
    ],
    'options' => [
        'program' => ['Residence', 'Talent', 'Research', 'Entrepreneurship', 'Employment'],
        'file_kind' => ['Report', 'Presentation', 'Manual', 'Dataset'],
        'lighting' => ['Full', 'Subtle', 'Off'],
        'lab_visibility' => ['Visible', 'Hidden'],
        'reactor_visibility' => ['Visible', 'Hidden'],
        'person_visibility' => ['Visible', 'Hidden'],
        'publication' => ['Draft', 'Preprint', 'Submitted', 'Published', 'Withdrawn', 'Archived'],
        'review' => ['Not assessed', 'Under Review', 'Peer Reviewed'],
        'stage' => ['Concept', 'Research', 'Prototype', 'Development', 'Internal Testing', 'Beta', 'Production', 'Archived'],
        'verification' => ['Self-Declared', 'Documented', 'External Verification Available', 'Independently Verified', 'Expired', 'Revoked'],
    ],
    'urls' => explode(' ', 'url zenodo journal github demo download documentation video'),
    'files' => explode(' ', 'cover lab logo portrait cv dossier pdf extra evidence clip attachment role_proof'),
    'reasons' => ['Research Collaboration' => 'تعاون بحثي', 'Technology Partnership' => 'شراكة تقنية', 'Business Opportunity' => 'فرصة عمل', 'Academic Invitation' => 'دعوة أكاديمية', 'Media Inquiry' => 'استفسار إعلامي', 'General Inquiry' => 'استفسار عام'],
];
