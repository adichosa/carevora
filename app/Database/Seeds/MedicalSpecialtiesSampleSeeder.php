<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/** Adds common specialties for development and demonstration. */
class MedicalSpecialtiesSampleSeeder extends Seeder
{
    public function run()
    {
        $specialties = [
            ['Family Medicine', 'FAMMED', 'Primary care across ages, prevention, and ongoing health needs.'],
            ['Internal Medicine', 'INTMED', 'Adult primary care and management of complex medical conditions.'],
            ['Pediatrics', 'PEDS', 'Medical care for infants, children, and adolescents.'],
            ['Obstetrics and Gynecology', 'OBGYN', 'Reproductive health, pregnancy, and gynecologic care.'],
            ['Cardiology', 'CARD', 'Diagnosis and treatment of heart and vascular conditions.'],
            ['Dermatology', 'DERM', 'Medical and surgical care of skin, hair, and nail conditions.'],
            ['Neurology', 'NEURO', 'Diagnosis and treatment of disorders of the nervous system.'],
            ['Psychiatry', 'PSYCH', 'Assessment and treatment of mental health conditions.'],
            ['Orthopedic Surgery', 'ORTHO', 'Surgical and nonsurgical care of bones, joints, and musculoskeletal conditions.'],
            ['Ophthalmology', 'OPHTH', 'Medical and surgical care of the eyes and visual system.'],
            ['Otolaryngology', 'ENT', 'Care of ear, nose, throat, head, and neck conditions.'],
            ['General Surgery', 'GENSURG', 'Surgical evaluation and treatment across a range of conditions.'],
            ['Oncology', 'ONC', 'Diagnosis and treatment of cancer.'],
            ['Radiology', 'RAD', 'Diagnostic imaging and image-guided procedures.'],
            ['Emergency Medicine', 'EMERG', 'Evaluation and treatment of urgent and emergency conditions.'],
            ['Gastroenterology', 'GASTRO', 'Care of digestive system and liver conditions.'],
            ['Endocrinology', 'ENDO', 'Care of hormone-related and metabolic conditions.'],
            ['Pulmonology', 'PULM', 'Care of lung and respiratory conditions.'],
            ['Nephrology', 'NEPH', 'Care of kidney conditions and related disorders.'],
            ['Urology', 'URO', 'Medical and surgical care of urinary tract and male reproductive conditions.'],
            ['Infectious Disease', 'ID', 'Diagnosis and treatment of complex infectious diseases.'],
        ];

        foreach ($specialties as [$name, $code, $description]) {
            $exists = $this->db->table('specialties')->where('specialty_code', $code)->countAllResults();
            if ($exists) continue;

            $this->db->table('specialties')->insert([
                'specialty_name' => $name,
                'specialty_code' => $code,
                'description' => $description,
                'status' => 'active',
            ]);
        }
    }
}
