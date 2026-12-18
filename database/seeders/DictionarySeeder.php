<?php

namespace Database\Seeders;

use App\Models\MedicalTerm;
use Illuminate\Database\Seeder;

/**
 * The starting medical dictionary (medical_terms and term_synonyms) for the
 * rule-based analysis engine. It covers the terms in the demo notes and the
 * SDD's worked example (5.4), with ICD-10-CM codes for diagnoses and symptoms.
 *
 * "Salbutamol" and "Panadol" are left out on purpose: the demo feedback reports
 * them as missed, and adding them from Feedback Review shows the dictionary
 * loop (FR-35, plan step 4: "A reported term is found in the next note analysed").
 */
class DictionarySeeder extends Seeder
{
    /** term, category, ICD-10 code, critical, synonyms */
    public const TERMS = [
        // Diagnoses
        ['hypertension', 'diagnosis', 'I10', false, ['HTN', 'high blood pressure', 'essential hypertension']],
        ['type 2 diabetes mellitus', 'diagnosis', 'E11.9', false, ['T2DM', 'DM2', 'type 2 diabetes', 'diabetes mellitus', 'diabetes']],
        ['hyperlipidemia', 'diagnosis', 'E78.5', false, ['HLD', 'high cholesterol']],
        ['tension-type headache', 'diagnosis', 'G44.209', false, ['tension headache', 'tension headaches']],
        ['obesity', 'diagnosis', 'E66.9', false, []],
        ['gastroesophageal reflux disease', 'diagnosis', 'K21.9', false, ['GERD', 'acid reflux']],
        ['coronary artery disease', 'diagnosis', 'I25.10', false, ['CAD']],
        ['angina pectoris', 'diagnosis', 'I20.9', false, ['angina']],
        ['myocardial infarction', 'diagnosis', 'I21.9', true, ['MI', 'heart attack']],
        ['heart failure', 'diagnosis', 'I50.9', false, ['CHF', 'congestive heart failure']],
        ['atrial fibrillation', 'diagnosis', 'I48.91', false, ['AFib', 'AF']],
        ['stroke', 'diagnosis', 'I63.9', true, ['CVA', 'cerebrovascular accident']],
        ['pulmonary embolism', 'diagnosis', 'I26.99', true, ['PE']],
        ['sepsis', 'diagnosis', 'A41.9', true, []],
        ['anaphylaxis', 'diagnosis', null, true, ['anaphylactic reaction']],
        ['breast cancer', 'diagnosis', 'C50.919', false, ['breast carcinoma']],
        ['acute appendicitis', 'diagnosis', 'K35.80', true, ['appendicitis']],
        ['peritonitis', 'diagnosis', 'K65.9', true, []],
        ['asthma', 'diagnosis', 'J45.909', false, []],
        ['chronic obstructive pulmonary disease', 'diagnosis', 'J44.9', false, ['COPD']],
        ['pneumonia', 'diagnosis', 'J18.9', false, []],
        ['chronic kidney disease', 'diagnosis', 'N18.9', false, ['CKD']],
        ['leukocytosis', 'diagnosis', 'D72.829', false, []],
        ['cardiomegaly', 'diagnosis', 'I51.7', false, []],
        ['shoulder impingement syndrome', 'diagnosis', 'M75.40', false, ['impingement syndrome']],
        ['rotator cuff tear', 'diagnosis', null, false, []],

        // Symptoms
        ['chest pain', 'symptom', 'R07.9', true, ['CP']],
        ['shortness of breath', 'symptom', 'R06.02', false, ['SOB']],
        ['dyspnea', 'symptom', 'R06.00', false, ['DOE', 'dyspnea on exertion']],
        ['headache', 'symptom', 'R51.9', false, ['headaches']],
        ['fatigue', 'symptom', 'R53.83', false, []],
        ['abdominal pain', 'symptom', 'R10.9', false, []],
        ['nausea', 'symptom', 'R11.0', false, []],
        ['vomiting', 'symptom', 'R11.10', false, ['emesis']],
        ['fever', 'symptom', 'R50.9', false, ['pyrexia', 'febrile']],
        ['cough', 'symptom', 'R05.9', false, []],
        ['wheezing', 'symptom', 'R06.2', false, []],
        ['edema', 'symptom', 'R60.9', false, ['oedema', 'swelling']],
        ['palpitations', 'symptom', 'R00.2', false, []],
        ['syncope', 'symptom', 'R55', false, ['fainting']],
        ['dizziness', 'symptom', 'R42', false, []],
        ['rash', 'symptom', 'R21', false, []],
        ['weight loss', 'symptom', 'R63.4', false, []],

        // Medications
        ['lisinopril', 'medication', null, false, []],
        ['amlodipine', 'medication', null, false, []],
        ['losartan', 'medication', null, false, []],
        ['metoprolol', 'medication', null, false, []],
        ['furosemide', 'medication', null, false, []],
        ['metformin', 'medication', null, false, []],
        ['insulin', 'medication', null, false, []],
        ['atorvastatin', 'medication', null, false, []],
        ['aspirin', 'medication', null, false, ['ASA', 'acetylsalicylic acid']],
        ['warfarin', 'medication', null, false, []],
        ['acetaminophen', 'medication', null, false, ['paracetamol']],
        ['ibuprofen', 'medication', null, false, []],
        ['naproxen', 'medication', null, false, []],
        ['omeprazole', 'medication', null, false, []],
        ['morphine', 'medication', null, false, []],
        ['codeine', 'medication', null, false, []],
        ['ondansetron', 'medication', null, false, []],
        ['piperacillin/tazobactam', 'medication', null, false, ['piperacillin']],
        ['penicillin', 'medication', null, false, []],
        ['amoxicillin', 'medication', null, false, []],
        ['sulfonamides', 'medication', null, false, ['sulfa drugs', 'sulfa']],
        ['albuterol', 'medication', null, false, []],
        ['fluticasone/salmeterol', 'medication', null, false, []],
        ['montelukast', 'medication', null, false, []],
        ['tiotropium', 'medication', null, false, []],
        ['prednisone', 'medication', null, false, []],

        // Procedures
        ['appendectomy', 'procedure', null, false, ['appendicectomy']],
        ['laparoscopic appendectomy', 'procedure', null, false, []],
        ['cholecystectomy', 'procedure', null, false, []],
        ['arthroscopy', 'procedure', null, false, []],
        ['colonoscopy', 'procedure', null, false, []],
        ['electrocardiogram', 'procedure', null, false, ['ECG', 'EKG']],
        ['chest x-ray', 'procedure', null, false, ['CXR']],
        ['computed tomography', 'procedure', null, false, ['CT', 'CT scan']],
        ['magnetic resonance imaging', 'procedure', null, false, ['MRI']],
        ['stress echocardiogram', 'procedure', null, false, ['stress echo']],
        ['cardiac catheterization', 'procedure', null, false, []],
        ['physical therapy', 'procedure', null, false, ['physiotherapy']],

        // Body parts
        ['chest', 'body_part', null, false, []],
        ['abdomen', 'body_part', null, false, []],
        ['right lower quadrant', 'body_part', null, false, ['RLQ']],
        ['shoulder', 'body_part', null, false, []],
        ['knee', 'body_part', null, false, []],
        ['lungs', 'body_part', null, false, ['lung']],
        ['heart', 'body_part', null, false, []],
        ['head', 'body_part', null, false, []],
    ];

    public function run(): void
    {
        foreach (self::TERMS as [$term, $category, $icd10, $critical, $synonyms]) {
            $row = MedicalTerm::updateOrCreate(
                ['term' => $term],
                ['category' => $category, 'icd10_code' => $icd10, 'is_critical' => $critical],
            );

            foreach ($synonyms as $synonym) {
                $row->synonyms()->updateOrCreate(['synonym' => $synonym]);
            }
        }
    }
}
