<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Adds a small, repeatable sample catalog for development and demonstration.
 * Existing catalog records are left untouched.
 */
class MedicationCatalogSampleSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        $ingredients = [
            'acetaminophen' => ['standardized_name' => 'Acetaminophen', 'ingredient_code' => 'USAN-ACETAMINOPHEN', 'description' => 'Analgesic and antipyretic active ingredient.'],
            'ibuprofen' => ['standardized_name' => 'Ibuprofen', 'ingredient_code' => 'USAN-IBUPROFEN', 'description' => 'Nonsteroidal anti-inflammatory active ingredient.'],
            'amoxicillin' => ['standardized_name' => 'Amoxicillin', 'ingredient_code' => 'USAN-AMOXICILLIN', 'description' => 'Aminopenicillin antibacterial active ingredient.'],
            'clavulanic acid' => ['standardized_name' => 'Clavulanic acid', 'ingredient_code' => 'USAN-CLAVULANIC-ACID', 'description' => 'Beta-lactamase inhibitor used with selected antibiotics.'],
            'metformin' => ['standardized_name' => 'Metformin hydrochloride', 'ingredient_code' => 'USAN-METFORMIN', 'description' => 'Biguanide antihyperglycemic active ingredient.'],
            'lisinopril' => ['standardized_name' => 'Lisinopril', 'ingredient_code' => 'USAN-LISINOPRIL', 'description' => 'Angiotensin-converting enzyme inhibitor.'],
            'atorvastatin' => ['standardized_name' => 'Atorvastatin calcium', 'ingredient_code' => 'USAN-ATORVASTATIN', 'description' => 'HMG-CoA reductase inhibitor.'],
            'omeprazole' => ['standardized_name' => 'Omeprazole', 'ingredient_code' => 'USAN-OMEPRAZOLE', 'description' => 'Proton pump inhibitor active ingredient.'],
        ];

        $ingredientIds = [];
        foreach ($ingredients as $name => $data) {
            $row = $this->db->table('medication_active_ingredients')->where('ingredient_name', $name)->get()->getRowArray();
            if (! $row) {
                $this->db->table('medication_active_ingredients')->insert($data + [
                    'ingredient_name' => $name,
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $id = (int) $this->db->insertID();
            } else {
                $id = (int) $row['id'];
            }
            $ingredientIds[$name] = $id;
        }

        $medicines = [
            ['generic_name' => 'acetaminophen', 'description' => 'Common nonprescription analgesic and antipyretic.', 'therapeutic_class' => 'Analgesics and antipyretics', 'atc_code' => 'N02BE01', 'form' => 'Tablet', 'strength' => '500 mg', 'route' => 'Oral', 'ingredient' => 'acetaminophen', 'amount' => '500', 'unit' => 'mg', 'brand' => 'Tylenol', 'manufacturer' => 'Kenvue', 'country' => 'United States', 'product_code' => 'DEMO-TYL-500'],
            ['generic_name' => 'ibuprofen', 'description' => 'Nonsteroidal anti-inflammatory medicine used for pain, fever, and inflammation.', 'therapeutic_class' => 'Nonsteroidal anti-inflammatory drugs', 'atc_code' => 'M01AE01', 'form' => 'Tablet', 'strength' => '200 mg', 'route' => 'Oral', 'ingredient' => 'ibuprofen', 'amount' => '200', 'unit' => 'mg', 'brand' => 'Advil', 'manufacturer' => 'Haleon', 'country' => 'United States', 'product_code' => 'DEMO-ADV-200'],
            ['generic_name' => 'amoxicillin', 'description' => 'Aminopenicillin antibiotic supplied in multiple dosage forms.', 'therapeutic_class' => 'Penicillin antibacterials', 'atc_code' => 'J01CA04', 'form' => 'Capsule', 'strength' => '500 mg', 'route' => 'Oral', 'ingredient' => 'amoxicillin', 'amount' => '500', 'unit' => 'mg', 'brand' => 'Amoxil', 'manufacturer' => 'GlaxoSmithKline', 'country' => 'United Kingdom', 'product_code' => 'DEMO-AMX-500'],
            ['generic_name' => 'amoxicillin / clavulanic acid', 'description' => 'Combination penicillin antibiotic with a beta-lactamase inhibitor.', 'therapeutic_class' => 'Penicillin combinations', 'atc_code' => 'J01CR02', 'form' => 'Tablet', 'strength' => '875 mg / 125 mg', 'route' => 'Oral', 'ingredient' => 'amoxicillin', 'amount' => '875', 'unit' => 'mg', 'brand' => 'Augmentin', 'manufacturer' => 'GlaxoSmithKline', 'country' => 'United Kingdom', 'product_code' => 'DEMO-AUG-875'],
            ['generic_name' => 'metformin', 'description' => 'Biguanide medicine used to improve glycemic control in type 2 diabetes.', 'therapeutic_class' => 'Blood glucose lowering medicines', 'atc_code' => 'A10BA02', 'form' => 'Tablet', 'strength' => '500 mg', 'route' => 'Oral', 'ingredient' => 'metformin', 'amount' => '500', 'unit' => 'mg', 'brand' => 'Glucophage', 'manufacturer' => 'Merck', 'country' => 'Germany', 'product_code' => 'DEMO-GLU-500'],
            ['generic_name' => 'lisinopril', 'description' => 'ACE inhibitor used for hypertension and selected cardiovascular indications.', 'therapeutic_class' => 'ACE inhibitors', 'atc_code' => 'C09AA03', 'form' => 'Tablet', 'strength' => '10 mg', 'route' => 'Oral', 'ingredient' => 'lisinopril', 'amount' => '10', 'unit' => 'mg', 'brand' => 'Zestril', 'manufacturer' => 'AstraZeneca', 'country' => 'United Kingdom', 'product_code' => 'DEMO-ZES-10'],
            ['generic_name' => 'atorvastatin', 'description' => 'Statin medicine used to lower LDL cholesterol and reduce cardiovascular risk.', 'therapeutic_class' => 'Lipid modifying agents', 'atc_code' => 'C10AA05', 'form' => 'Tablet', 'strength' => '20 mg', 'route' => 'Oral', 'ingredient' => 'atorvastatin', 'amount' => '20', 'unit' => 'mg', 'brand' => 'Lipitor', 'manufacturer' => 'Pfizer', 'country' => 'United States', 'product_code' => 'DEMO-LIP-20'],
            ['generic_name' => 'omeprazole', 'description' => 'Proton pump inhibitor used for acid-related gastrointestinal conditions.', 'therapeutic_class' => 'Proton pump inhibitors', 'atc_code' => 'A02BC01', 'form' => 'Delayed-release capsule', 'strength' => '20 mg', 'route' => 'Oral', 'ingredient' => 'omeprazole', 'amount' => '20', 'unit' => 'mg', 'brand' => 'Prilosec', 'manufacturer' => 'Procter & Gamble', 'country' => 'United States', 'product_code' => 'DEMO-PRI-20'],
        ];

        foreach ($medicines as $medicine) {
            $med = $this->db->table('medication_catalog')->where('generic_name', $medicine['generic_name'])->get()->getRowArray();
            if (! $med) {
                $this->db->table('medication_catalog')->insert([
                    'generic_name' => $medicine['generic_name'],
                    'description' => $medicine['description'],
                    'therapeutic_class' => $medicine['therapeutic_class'],
                    'atc_code' => $medicine['atc_code'],
                    'catalog_status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $medicationId = (int) $this->db->insertID();
            } else {
                $medicationId = (int) $med['id'];
            }

            $form = $this->db->table('medication_formulations')->where('medication_id', $medicationId)->where('dosage_form', $medicine['form'])->where('strength', $medicine['strength'])->where('route', $medicine['route'])->get()->getRowArray();
            if (! $form) {
                $this->db->table('medication_formulations')->insert([
                    'medication_id' => $medicationId,
                    'dosage_form' => $medicine['form'],
                    'strength' => $medicine['strength'],
                    'route' => $medicine['route'],
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $formulationId = (int) $this->db->insertID();
            } else {
                $formulationId = (int) $form['id'];
            }

            if (! $this->db->table('medication_formulation_ingredients')->where('formulation_id', $formulationId)->where('ingredient_id', $ingredientIds[$medicine['ingredient']])->countAllResults()) {
                $this->db->table('medication_formulation_ingredients')->insert([
                    'formulation_id' => $formulationId,
                    'ingredient_id' => $ingredientIds[$medicine['ingredient']],
                    'ingredient_amount' => $medicine['amount'],
                    'amount_unit' => $medicine['unit'],
                    'created_at' => $now,
                ]);
            }
            if ($medicine['generic_name'] === 'amoxicillin / clavulanic acid' && ! $this->db->table('medication_formulation_ingredients')->where('formulation_id', $formulationId)->where('ingredient_id', $ingredientIds['clavulanic acid'])->countAllResults()) {
                $this->db->table('medication_formulation_ingredients')->insert([
                    'formulation_id' => $formulationId,
                    'ingredient_id' => $ingredientIds['clavulanic acid'],
                    'ingredient_amount' => '125',
                    'amount_unit' => 'mg',
                    'created_at' => $now,
                ]);
            }

            $brand = $this->db->table('medication_brands')->where('brand_name', $medicine['brand'])->get()->getRowArray();
            if (! $brand) {
                $this->db->table('medication_brands')->insert([
                    'brand_name' => $medicine['brand'],
                    'manufacturer' => $medicine['manufacturer'],
                    'country_of_origin' => $medicine['country'],
                    'description' => 'Sample catalog brand entry for demonstration.',
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $brandId = (int) $this->db->insertID();
            } else {
                $brandId = (int) $brand['id'];
            }

            if (! $this->db->table('medication_brand_formulations')->where('brand_id', $brandId)->where('formulation_id', $formulationId)->countAllResults()) {
                $this->db->table('medication_brand_formulations')->insert([
                    'brand_id' => $brandId,
                    'formulation_id' => $formulationId,
                    'product_code' => $medicine['product_code'],
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
