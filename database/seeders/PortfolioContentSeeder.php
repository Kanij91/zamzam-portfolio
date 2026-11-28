<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\SkillCategory;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Profile;
use App\Models\Referee;
use App\Models\Skill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PortfolioContentSeeder extends Seeder
{
    /**
     * Seed default portfolio content idempotently using create-if-missing semantics.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedProfile();
            $this->seedSkills();
            $this->seedExperiences();
            $this->seedEducation();
            $this->seedReferees();
        });
    }

    private function seedProfile(): void
    {
        if (Profile::query()->exists()) {
            return;
        }

        Profile::query()->create([
            'full_name' => 'Zamzam Mohammed',
            'headline' => 'ICT Professional | Computer Hardware, Software & Network Support',
            'hero_tagline' => 'Keeping computers, networks and information systems running reliably — in Mombasa and beyond.',
            'hero_lead' => "I'm an ICT professional and Diploma in ICT student at Kenya Coast National Polytechnic, with hands-on experience in hardware repair, software troubleshooting, network diagnostics, CCTV installation and SHA records management. I help teams stay productive by resolving technical issues quickly and handling their data responsibly.",
            'about_summary' => implode("\n\n", [
                'I am a dedicated ICT professional based in Mombasa, Kenya, currently pursuing a Diploma in Information Communication Technology at Kenya Coast National Polytechnic (2024 – Present). My work centres on three areas: computer hardware and software support, networking and surveillance systems, and data and information systems.',
                'During my ICT practical attachment, I troubleshot hardware and software faults and restored systems to working order, carried out network diagnostics and information systems maintenance, installed and supported CCTV systems to keep them running, and managed records on the Social Health Authority (SHA) system — always handling confidential information with care.',
                "Outside of day-to-day support, I enjoy researching emerging technology trends, exploring web design and development, and sharpening my problem-solving through continuous reading. I'm keen to bring this curiosity and practical experience to a team that values reliable, well-supported technology.",
            ]),
            'location' => 'Mombasa, Kenya',
            'email' => 'Zamzammoha100@gmail.com',
            'phone' => '0746 666 074',
            'interests' => [
                'Online research & emerging technology trends',
                'Web design and development',
                'Problem-solving and continuous reading',
            ],
            'avatar_path' => null,
            'cv_path' => null,
            'cv_original_name' => null,
            'cv_uploaded_at' => null,
        ]);
    }

    private function seedSkills(): void
    {
        if (Skill::query()->exists()) {
            return;
        }

        $skills = [
            // Hardware & Software Support
            [
                'category' => SkillCategory::HardwareSoftware,
                'name' => 'Computer repair & hardware maintenance',
                'sort_order' => 1,
                'is_visible' => true,
            ],
            [
                'category' => SkillCategory::HardwareSoftware,
                'name' => 'Software installation & troubleshooting',
                'sort_order' => 2,
                'is_visible' => true,
            ],
            [
                'category' => SkillCategory::HardwareSoftware,
                'name' => 'System diagnostics & restoration',
                'sort_order' => 3,
                'is_visible' => true,
            ],

            // Networking & Surveillance
            [
                'category' => SkillCategory::NetworkingSurveillance,
                'name' => 'Networking fundamentals & system support',
                'sort_order' => 1,
                'is_visible' => true,
            ],
            [
                'category' => SkillCategory::NetworkingSurveillance,
                'name' => 'Connectivity diagnostics & maintenance',
                'sort_order' => 2,
                'is_visible' => true,
            ],
            [
                'category' => SkillCategory::NetworkingSurveillance,
                'name' => 'CCTV installation, maintenance & support',
                'sort_order' => 3,
                'is_visible' => true,
            ],

            // Data & Information Systems
            [
                'category' => SkillCategory::DataInformationSystems,
                'name' => 'SHA (Social Health Authority) system software operation',
                'sort_order' => 1,
                'is_visible' => true,
            ],
            [
                'category' => SkillCategory::DataInformationSystems,
                'name' => 'Data entry & records management',
                'sort_order' => 2,
                'is_visible' => true,
            ],
            [
                'category' => SkillCategory::DataInformationSystems,
                'name' => 'Confidential information handling',
                'sort_order' => 3,
                'is_visible' => true,
            ],
        ];

        foreach ($skills as $skill) {
            Skill::query()->create($skill);
        }
    }

    private function seedExperiences(): void
    {
        if (Experience::query()->exists()) {
            return;
        }

        Experience::query()->create([
            'title' => 'ICT Practical Attachment',
            'organisation' => null,
            'period_label' => null,
            'duties' => [
                'Hardware and software troubleshooting and system restoration',
                'Network diagnostics and information systems maintenance',
                'CCTV installation and uptime support',
                'SHA (Social Health Authority) records management',
                'Confidential data handling',
            ],
            'sort_order' => 1,
            'is_visible' => true,
        ]);
    }

    private function seedEducation(): void
    {
        if (Education::query()->exists()) {
            return;
        }

        $entries = [
            [
                'qualification' => 'Diploma in Information Communication Technology',
                'institution' => 'Kenya Coast National Polytechnic',
                'period_label' => '2024 – Present',
                'sort_order' => 1,
            ],
            [
                'qualification' => 'Kenya Certificate of Secondary Education (KCSE)',
                'institution' => null,
                'period_label' => 'Completed 2021',
                'sort_order' => 2,
            ],
            [
                'qualification' => 'Kenya Certificate of Primary Education (KCPE)',
                'institution' => null,
                'period_label' => 'Completed 2017',
                'sort_order' => 3,
            ],
        ];

        foreach ($entries as $entry) {
            Education::query()->create($entry);
        }
    }

    private function seedReferees(): void
    {
        if (Referee::query()->exists()) {
            return;
        }

        $referees = [
            [
                'name' => 'Muniir Abubakar',
                'position' => 'IT Manager',
                'sort_order' => 1,
                'is_public' => true,
            ],
            [
                'name' => 'Thomas Kombo',
                'position' => 'Kenya Coast National Polytechnic',
                'sort_order' => 2,
                'is_public' => true,
            ],
        ];

        foreach ($referees as $referee) {
            Referee::query()->create($referee);
        }
    }
}
