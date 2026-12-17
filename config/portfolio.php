<?php

$icons = explode(' ', 'house user-round layout-grid atom award mail git-branch book-open layers code-xml sun sprout cpu settings shield-check waves');

return [
    'github_token' => env('PERSONAL_GITHUB_TOKEN'),
    'navigation' => ['home' => 'house', 'about' => 'user-round', 'projects' => 'layout-grid', 'publications' => 'atom', 'achievements' => 'award', 'contact' => 'mail', 'research' => 'atom', 'profiles' => 'user-round'],
    'default_menu' => 'home,about,projects,publications,achievements,contact',
    'default_sections' => 'projects,research,achievements',
    'types' => [
        'site' => ['Homepage', 'الرئيسية', 'headline font heading_font ink icon_home icon_about icon_projects icon_publications icon_achievements icon_contact icon_research icon_profiles specialties hero_order sections accent lab reactor logo portrait cv dossier limit menu nav_home nav_about nav_research nav_projects nav_publications nav_achievements nav_profiles nav_contact lighting lab_visibility reactor_visibility person_visibility footer_title footer_text contact_label brand research_heading projects_heading research_text projects_text'],
        'about' => ['About Me', 'نبذة عني', 'experience skills interests entrepreneurship vision'],
        'credentials' => ['Credential categories', 'تصنيفات الإنجازات', ''],
        'categories' => ['Project categories', 'تصنيفات المشروعات', ''],
        'timeline' => ['Timeline', 'المسيرة المهنية', 'date organization'],
        'areas' => ['Research', 'الأبحاث', ''],
        'research' => ['Publications', 'المنشورات', 'card_title icon objectives conclusions theme_title theme_summary theme_icon theme_position authors category subfields keywords date doi zenodo orcid journal publisher type publication review license version citation abstract methodology findings limitations references pdf extra'],
        'projects' => ['Projects', 'المشروعات', 'screen objectives owner contribution category problem solution technology start date version stage results impact github demo download documentation video clip attachment file_kind role_proof gallery related'],
        'achievements' => ['Achievements & Recognition', 'الإنجازات والتكريم', 'icon organization type credential venue role date expiry reviewed certificate verification evidence related'],
        'profiles' => ['Profiles & IDs', 'الحسابات والمعرّفات', 'identifier membership'],
        'portfolio' => ['Private portfolios', 'ملفات التقديم الخاصة', 'program selection'],
    ],
    'orders' => [
        'menu' => ['home', 'about', 'research', 'projects', 'publications', 'contact', 'achievements', 'profiles'],
        'hero_order' => ['title', 'summary', 'specialties'],
        'sections' => ['about', 'areas', 'projects', 'research', 'achievements', 'profiles'],
    ],
    'options' => [
        'font' => ['Amiri', 'Kufi', 'MeSans', 'MeSerif'],
        'heading_font' => ['Kufi', 'Amiri', 'MeSerif', 'MeSans'],
        'screen' => ['cx', 'mq', 'rank'],
        'icon' => $icons, 'theme_icon' => $icons,
        ...array_fill_keys(explode(' ', 'icon_home icon_about icon_projects icon_publications icon_achievements icon_contact icon_research icon_profiles'), $icons),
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
