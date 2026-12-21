<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/** Adds repeatable starter diagnostic master data for development and demonstration. */
class DiagnosticCatalogSampleSeeder extends Seeder
{
    public function run()
    {
        $categories = [
            ['Laboratory – Hematology', 'LAB-HEME', 'Blood cell counts, morphology, and coagulation studies.'],
            ['Laboratory – Chemistry', 'LAB-CHEM', 'Electrolytes, renal and liver measures, glucose, and related chemistry tests.'],
            ['Laboratory – Endocrinology', 'LAB-ENDO', 'Hormone and endocrine function testing.'],
            ['Laboratory – Urinalysis', 'LAB-UA', 'Urine screening and microscopy.'],
            ['Laboratory – Microbiology', 'LAB-MICRO', 'Culture and other tests for infectious organisms.'],
            ['Diagnostic Imaging', 'DIAG-IMG', 'Radiography, ultrasound, CT, MRI, and other imaging studies.'],
            ['Cardiology Diagnostics', 'DIAG-CARD', 'Electrocardiography and related cardiac diagnostic procedures.'],
            ['Pathology', 'DIAG-PATH', 'Tissue and cytology examination.'],
        ];

        $categoryIds = [];
        foreach ($categories as [$name, $code, $description]) {
            $row = $this->db->table('diagnostic_categories')->where('category_code', $code)->get()->getRowArray();
            if (! $row) {
                $this->db->table('diagnostic_categories')->insert([
                    'category_name' => $name,
                    'category_code' => $code,
                    'description' => $description,
                    'status' => 'active',
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
                $categoryIds[$code] = (int) $this->db->insertID();
            } else {
                $categoryIds[$code] = (int) $row['id'];
            }
        }

        $tests = [
            ['CBC', 'Complete blood count', 'LAB-HEME', 'laboratory', 'EDTA whole blood', 'structured', 'Cell counts and related hematology measurements.'],
            ['BMP', 'Basic metabolic panel', 'LAB-CHEM', 'laboratory', 'Serum or plasma', 'structured', 'Common electrolyte, renal function, glucose, and acid-base measurements.'],
            ['CMP', 'Comprehensive metabolic panel', 'LAB-CHEM', 'laboratory', 'Serum or plasma', 'structured', 'Metabolic panel including electrolytes, renal measures, glucose, proteins, and liver-associated measurements.'],
            ['LIPID', 'Lipid panel', 'LAB-CHEM', 'laboratory', 'Serum or plasma', 'structured', 'Cholesterol and triglyceride measurements. Follow local laboratory guidance for collection preparation.'],
            ['A1C', 'Hemoglobin A1c', 'LAB-CHEM', 'laboratory', 'EDTA whole blood', 'numeric', 'Hemoglobin A1c measurement for assessment of longer-term glycemia.'],
            ['TSH', 'Thyroid-stimulating hormone', 'LAB-ENDO', 'laboratory', 'Serum or plasma', 'numeric', 'Thyroid-stimulating hormone measurement.'],
            ['UA', 'Urinalysis', 'LAB-UA', 'laboratory', 'Urine', 'structured', 'Urine dipstick and/or microscopic examination as configured by the laboratory.'],
            ['URINE-CULT', 'Urine culture', 'LAB-MICRO', 'laboratory', 'Urine', 'text', 'Culture of urine with organism identification and susceptibility reporting when indicated.'],
            ['PT-INR', 'Prothrombin time and INR', 'LAB-HEME', 'laboratory', 'Citrated plasma', 'structured', 'Coagulation test with prothrombin time and international normalized ratio.'],
            ['CREAT', 'Serum creatinine', 'LAB-CHEM', 'laboratory', 'Serum or plasma', 'numeric', 'Creatinine measurement; any calculated estimates should be reported according to local laboratory configuration.'],
            ['ECG-12', '12-lead electrocardiogram', 'DIAG-CARD', 'procedure', null, 'report', 'Standard 12-lead electrocardiogram with interpretation/report.'],
            ['XR-CHEST-2V', 'Chest radiograph, two views', 'DIAG-IMG', 'imaging', null, 'report', 'Two-view chest radiographic examination with radiology report.'],
            ['US-ABD-COMP', 'Complete abdominal ultrasound', 'DIAG-IMG', 'imaging', null, 'report', 'Ultrasound examination of the abdomen; preparation follows local imaging protocol.'],
            ['CT-HEAD-NC', 'CT head without contrast', 'DIAG-IMG', 'imaging', null, 'report', 'Noncontrast computed tomography examination of the head with radiology report.'],
            ['PATH-HIST', 'Surgical pathology examination', 'DIAG-PATH', 'laboratory', 'Tissue', 'report', 'Pathologic examination of submitted tissue with final report.'],
        ];

        foreach ($tests as [$code, $name, $categoryCode, $type, $specimen, $resultType, $description]) {
            if ($this->db->table('diagnostic_test_catalog')->where('test_code', $code)->countAllResults()) continue;
            $this->db->table('diagnostic_test_catalog')->insert([
                'category_id' => $categoryIds[$categoryCode],
                'test_code' => $code,
                'test_name' => $name,
                'description' => $description,
                'test_type' => $type,
                'specimen_type' => $specimen,
                'result_type' => $resultType,
                'result_unit' => null,
                'reference_range' => null,
                'turnaround_minutes' => null,
                'requires_fasting' => 0,
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
