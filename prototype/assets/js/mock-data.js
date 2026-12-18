/* ===========================================
   CNAS - Mock Data
   Centralized synthetic data for all demonstrations.
   ALL DATA IS FICTIONAL — NOT REAL PATIENT INFORMATION
   =========================================== */

const MOCK_DATA = {
    // ===== USERS =====
    users: [
        {
            id: 'USR-001',
            name: 'Dr. Sarah Mitchell',
            username: 'sarah.mitchell',
            email: 'sarah.mitchell@hospital.demo',
            password: 'password123!',
            role: 'provider',
            licenseId: 'MD-2024-78901',
            department: 'Internal Medicine',
            status: 'active',
            avatar: 'SM',
            joinDate: '2024-06-15',
            lastLogin: '2025-01-14T09:30:00',
            mfaEnabled: true,
            notesCount: 42,
            analysesCount: 38
        },
        {
            id: 'USR-002',
            name: 'James Rodriguez, RN',
            username: 'james.rodriguez',
            email: 'james.rodriguez@hospital.demo',
            password: 'password123!',
            role: 'staff',
            department: 'Nursing & Clinical Support',
            status: 'active',
            avatar: 'JR',
            joinDate: '2024-08-20',
            lastLogin: '2025-01-14T08:15:00',
            mfaEnabled: false,
            notesCount: 28,
            analysesCount: 22
        },
        {
            id: 'USR-003',
            name: 'Alex Vance (System Admin)',
            username: 'admin',
            email: 'admin@hospital.demo',
            password: 'password123!',
            role: 'admin',
            department: 'Health Informatics & IT',
            status: 'active',
            avatar: 'AV',
            joinDate: '2024-01-10',
            lastLogin: '2025-01-14T10:00:00',
            mfaEnabled: true,
            notesCount: 0,
            analysesCount: 0
        },
        {
            id: 'USR-004',
            name: 'Dr. Emily Chen',
            username: 'emily.chen',
            email: 'emily.chen@hospital.demo',
            password: 'password123!',
            role: 'provider',
            licenseId: 'MD-2023-45612',
            department: 'Cardiology',
            status: 'active',
            avatar: 'EC',
            joinDate: '2024-03-01',
            lastLogin: '2025-01-13T16:45:00',
            mfaEnabled: true,
            notesCount: 35,
            analysesCount: 31
        },
        {
            id: 'USR-005',
            name: 'Dr. Michael Torres',
            username: 'michael.torres',
            email: 'michael.torres@hospital.demo',
            password: 'password123!',
            role: 'provider',
            licenseId: 'MD-2022-33201',
            department: 'Emergency Medicine',
            status: 'pending',
            avatar: 'MT',
            joinDate: '2025-01-10',
            lastLogin: null,
            mfaEnabled: false,
            notesCount: 0,
            analysesCount: 0
        },
        {
            id: 'USR-006',
            name: 'Lisa Park, CPT',
            username: 'lisa.park',
            email: 'lisa.park@hospital.demo',
            password: 'password123!',
            role: 'staff',
            department: 'Medical Records',
            status: 'active',
            avatar: 'LP',
            joinDate: '2024-09-15',
            lastLogin: '2025-01-14T07:30:00',
            mfaEnabled: false,
            notesCount: 15,
            analysesCount: 12
        },
        {
            id: 'USR-008',
            name: 'Jordan Taylor',
            username: 'jordan.taylor',
            email: 'jordan.taylor@hospital.demo',
            password: 'password123!',
            role: 'patient',
            department: null,
            phone: '01012345678',
            nationalId: '29801011234567',
            dateOfBirth: '1998-01-01',
            linkedPatientRef: null,
            status: 'active',
            avatar: 'JT',
            joinDate: '2025-01-05',
            lastLogin: '2025-01-14T08:00:00',
            mfaEnabled: false,
            notesCount: 0,
            analysesCount: 0
        },
        {
            id: 'USR-007',
            name: 'Dr. Robert Kim',
            username: 'robert.kim',
            email: 'robert.kim@hospital.demo',
            password: 'password123!',
            role: 'provider',
            licenseId: 'MD-2021-99887',
            department: 'Pulmonology',
            status: 'suspended',
            avatar: 'RK',
            joinDate: '2024-02-20',
            lastLogin: '2024-12-20T14:00:00',
            mfaEnabled: true,
            notesCount: 50,
            analysesCount: 47
        }
    ],

    // ===== CLINICAL NOTES =====
    notes: [
        {
            id: 'NOTE-001',
            title: 'Annual Comprehensive Physical — Patient PT-0891',
            patientRef: 'PT-2024-0891',
            userId: 'USR-001',
            authorName: 'Dr. Sarah Mitchell',
            fileType: 'txt',
            fileSize: '12.4 KB',
            status: 'analyzed',
            reviewStatus: 'reviewed',
            uploadDate: '2025-01-12T10:30:00',
            analyzedDate: '2025-01-12T10:32:15',
            ocrConfidence: 98,
            tags: ['physical-exam', 'internal-medicine', 'annual'],
            noteText: `CLINICAL NOTE — Comprehensive Outpatient Evaluation
Date of Encounter: January 12, 2025
Patient Identifier: [PT-2024-0891]
Attending Physician: Dr. Sarah Mitchell, MD — Internal Medicine

CHIEF COMPLAINT:
Patient presents for annual physical examination. Reports feeling generally well.
Complains of occasional headaches over the past 2 months, approximately 2-3 times per week.
Also notes mild fatigue in the afternoons.

HISTORY OF PRESENT ILLNESS:
58-year-old male presenting for routine annual exam. Patient reports occasional tension-type headaches, typically in the bilateral temporal regions, rated 4/10, relieved by acetaminophen. Denies visual changes, nausea, or aura. Reports mild afternoon fatigue but denies excessive daytime sleepiness. Sleep quality is described as fair, averaging 6 hours per night. No recent weight changes. Appetite is good.

PAST MEDICAL HISTORY:
1. Essential Hypertension — diagnosed 2018, controlled on current medications
2. Type 2 Diabetes Mellitus — diagnosed 2020, managed with oral hypoglycemics
3. Hyperlipidemia — diagnosed 2019
4. Appendectomy — 2005
5. Right knee arthroscopy — 2015

MEDICATIONS:
1. Lisinopril 20 mg PO daily
2. Metformin 1000 mg PO twice daily
3. Atorvastatin 40 mg PO daily at bedtime
4. Aspirin 81 mg PO daily
5. Acetaminophen 500 mg PO PRN for headaches

ALLERGIES:
1. Penicillin — causes rash and hives
2. Sulfa drugs — causes severe GI upset and nausea

FAMILY HISTORY:
Mother: Breast cancer (diagnosed age 62), Hypertension
Father: Myocardial infarction (age 65, deceased), Type 2 Diabetes
Brother: Hyperlipidemia
Patient has no personal history of cancer.

SOCIAL HISTORY:
Non-smoker. Occasional alcohol use (1-2 drinks per week). Retired engineer. Lives with spouse. Exercises 3 times per week (walking 30 minutes). Denies illicit drug use.

REVIEW OF SYSTEMS:
General: Mild fatigue, no fever, no weight loss
HEENT: Occasional headaches as noted, denies vision changes, no hearing loss
Cardiovascular: Denies chest pain, palpitations, or edema
Respiratory: Denies cough, shortness of breath, or wheezing
GI: Denies nausea, vomiting, diarrhea, or constipation
GU: Denies dysuria, frequency, or urgency
MSK: Occasional right knee stiffness, no joint swelling
Neuro: Denies numbness, tingling, or weakness
Psych: Denies depression or anxiety

PHYSICAL EXAMINATION:
Vitals: BP 138/82 mmHg, HR 76 bpm, RR 16, Temp 98.4 F, SpO2 98%, BMI 27.8
General: Well-appearing male, no acute distress
HEENT: PERRLA, EOMI, TMs clear, oropharynx normal
Neck: No lymphadenopathy, no thyromegaly, no JVD
Cardiovascular: RRR, no murmurs, gallops, or rubs
Lungs: Clear to auscultation bilaterally
Abdomen: Soft, non-tender, non-distended, normal bowel sounds
Extremities: No edema, pulses 2+ bilaterally
Neuro: Alert and oriented x4, CN II-XII intact, strength 5/5 all extremities

LABORATORY RESULTS:
HbA1c: 7.2% (target <7.0%)
Fasting Glucose: 142 mg/dL (elevated)
Total Cholesterol: 198 mg/dL
LDL: 112 mg/dL (target <100 mg/dL)
HDL: 48 mg/dL
Triglycerides: 190 mg/dL (elevated)
BUN: 18 mg/dL
Creatinine: 1.1 mg/dL
eGFR: 72 mL/min (mildly reduced)
CBC: Within normal limits
TSH: 2.4 mIU/L (normal)

ASSESSMENT AND PLAN:
1. Essential Hypertension — borderline controlled. BP 138/82 today. Continue Lisinopril 20 mg daily. Reinforce dietary modifications (DASH diet). Recheck BP in 4 weeks. Consider increasing dose if BP remains above target.

2. Type 2 Diabetes Mellitus — suboptimally controlled. HbA1c 7.2%, fasting glucose 142 mg/dL. Continue Metformin 1000 mg BID. Reinforce dietary counseling and exercise. Consider adding a second agent if HbA1c remains above 7% at next visit. Repeat HbA1c in 3 months.

3. Hyperlipidemia — LDL above target. Continue Atorvastatin 40 mg daily. Discuss dietary changes. Repeat lipid panel in 3 months.

4. Tension headaches — likely related to stress and poor sleep. Recommend sleep hygiene measures, aim for 7-8 hours nightly. Continue acetaminophen PRN. If headaches worsen or change in character, refer to Neurology.

5. Reduced eGFR (72 mL/min) — likely related to diabetes and hypertension. Monitor renal function every 6 months. Ensure adequate hydration. Avoid nephrotoxic agents.

6. Health maintenance — Flu vaccine administered today. Colonoscopy due (last performed 2018). Referral placed for colonoscopy. PSA screening discussed.

FOLLOW-UP: Return in 3 months for diabetes and blood pressure management. Sooner if symptoms worsen.

Electronically signed by: Dr. Sarah Mitchell, MD
Date: January 12, 2025`,
            versions: [
                { version: 1, date: '2025-01-12T10:30:00', user: 'Dr. Sarah Mitchell', action: 'Uploaded text document' },
                { version: 2, date: '2025-01-12T10:32:15', user: 'System (NLP v2.1)', action: 'Completed simulated NLP extraction' },
                { version: 3, date: '2025-01-12T11:15:00', user: 'Dr. Sarah Mitchell', action: 'Reviewed and approved 28 entities' }
            ]
        },
        {
            id: 'NOTE-002',
            title: 'Cardiology Consultation — New Onset Exertional Dyspnea',
            patientRef: 'PT-2024-1234',
            userId: 'USR-004',
            authorName: 'Dr. Emily Chen',
            fileType: 'txt',
            fileSize: '8.7 KB',
            status: 'analyzed',
            reviewStatus: 'needs-review',
            uploadDate: '2025-01-13T14:20:00',
            analyzedDate: '2025-01-13T14:22:30',
            ocrConfidence: 99,
            tags: ['cardiology', 'consultation', 'chest-pain'],
            noteText: `CARDIOLOGY CONSULTATION NOTE
Date of Encounter: January 13, 2025
Patient Identifier: [PT-2024-1234]
Referring Provider: Dr. James Wilson, MD
Consulting Cardiologist: Dr. Emily Chen, MD — Cardiology

REASON FOR CONSULTATION:
Evaluation of new-onset chest pain and shortness of breath.

HISTORY OF PRESENT ILLNESS:
45-year-old female referred for evaluation of intermittent chest pain for 3 weeks. Pain is described as substernal pressure, non-radiating, lasting 5-10 minutes, occurs with moderate exertion (climbing stairs, brisk walking), relieved by rest. Patient also reports new-onset dyspnea on exertion. Denies chest pain at rest, orthopnea, or PND. No syncope or presyncope. Denies palpitations.

PAST MEDICAL HISTORY:
1. Possible hypertension — elevated readings at primary care, not yet on medication
2. Obesity — BMI 33.5
3. GERD — managed with omeprazole
4. Cholecystectomy — 2019

MEDICATIONS:
1. Omeprazole 20 mg PO daily
2. Multivitamin daily
3. Ibuprofen 400 mg PO PRN (uses 3-4 times weekly for chronic knee pain)

ALLERGIES: No known drug allergies (NKDA)

FAMILY HISTORY:
Father: Coronary artery disease, CABG at age 58
Mother: Type 2 Diabetes, Hypertension
Sister: Healthy, no significant medical history

SOCIAL HISTORY:
Former smoker (quit 5 years ago, 10 pack-year history). Social alcohol use. Works as an accountant (sedentary). Married with two children.

PHYSICAL EXAMINATION:
Vitals: BP 148/92 mmHg, HR 88 bpm, RR 18, Temp 98.2 F, SpO2 97%, BMI 33.5
General: Mildly anxious-appearing female, NAD
Cardiovascular: RRR, S1/S2 normal, no S3/S4, no murmurs
Lungs: Clear bilaterally
Extremities: Trace bilateral ankle edema
Neck: No JVD, no carotid bruits

DIAGNOSTIC RESULTS:
ECG: Normal sinus rhythm, no ST-T changes
Chest X-ray: Mild cardiomegaly, no infiltrates, no effusion
Troponin: Negative x2

ASSESSMENT:
1. Exertional chest pain — concerning for possible angina given risk factors (family history of premature CAD, former smoker, obesity, possible HTN). Need to rule out significant coronary artery disease.
2. New hypertension — BP 148/92, needs treatment initiation.
3. Dyspnea on exertion — likely multifactorial (deconditioning, obesity, possible cardiac).
4. Chronic NSAID use — caution given cardiovascular risk and hypertension.

PLAN:
1. Schedule exercise stress echocardiogram within 1 week.
2. Start Amlodipine 5 mg PO daily for hypertension.
3. Lipid panel ordered — consider statin therapy based on results.
4. Advise discontinuation of ibuprofen; recommend acetaminophen for pain.
5. Cardiac risk factor modification counseling provided.
6. Return for follow-up in 2 weeks with stress echo results.
7. If stress echo is abnormal, will proceed with cardiac catheterization.

Electronically signed by: Dr. Emily Chen, MD — Cardiology
Date: January 13, 2025`,
            versions: [
                { version: 1, date: '2025-01-13T14:20:00', user: 'Dr. Emily Chen', action: 'Uploaded text document' },
                { version: 2, date: '2025-01-13T14:22:30', user: 'System (NLP v2.1)', action: 'Completed simulated NLP extraction' }
            ]
        },
        {
            id: 'NOTE-003',
            title: 'Emergency Department — Acute Abdominal Pain',
            patientRef: 'PT-2025-0056',
            userId: 'USR-002',
            authorName: 'James Rodriguez, RN',
            fileType: 'txt',
            fileSize: '6.2 KB',
            status: 'analyzed',
            reviewStatus: 'needs-review',
            uploadDate: '2025-01-14T02:15:00',
            analyzedDate: '2025-01-14T02:17:45',
            ocrConfidence: 99,
            tags: ['emergency', 'acute-care', 'surgical'],
            noteText: `EMERGENCY DEPARTMENT ENCOUNTER
Date & Time: January 14, 2025 — 02:15 AM
Patient Identifier: [PT-2025-0056]
Treating Physician: Dr. Sarah Mitchell, MD
Triage Nurse: James Rodriguez, RN

CHIEF COMPLAINT:
Severe right lower quadrant abdominal pain and vomiting for 6 hours.

HISTORY OF PRESENT ILLNESS:
32-year-old female presents to the ED with acute onset of severe right lower quadrant abdominal pain beginning approximately 6 hours ago. Pain is sharp, constant, rated 8/10, worsened by movement. Associated with nausea and 3 episodes of non-bloody, non-bilious vomiting. Patient reports low-grade fever at home. Denies diarrhea. Last menstrual period was 2 weeks ago, regular. Denies vaginal bleeding or discharge. No urinary symptoms.

PAST MEDICAL HISTORY:
No significant past medical history.
No prior surgeries.

MEDICATIONS: Oral contraceptives

ALLERGIES: Codeine — causes severe nausea and vomiting

PHYSICAL EXAMINATION:
Vitals: BP 118/76 mmHg, HR 102 bpm, RR 20, Temp 100.8 F (38.2 C), SpO2 99%
General: Young female in obvious acute distress, guarding abdomen
Abdomen: Markedly tender RLQ with rebound tenderness and involuntary guarding. Positive McBurney's point tenderness. Positive Rovsing's sign. Decreased bowel sounds.
Pelvic: Deferred — no vaginal bleeding noted.

LABORATORY RESULTS:
WBC: 14,200/uL (elevated, leukocytosis)
Hemoglobin: 13.8 g/dL
Platelets: 245,000/uL
CRP: 48 mg/L (elevated inflammatory marker)
Urine hCG: Negative (pregnancy ruled out)
Urinalysis: Normal, no pyuria

IMAGING:
CT Abdomen and Pelvis with IV contrast: Acute appendicitis with periappendiceal fat stranding. Appendix dilated to 11 mm. No appendicolith. No perforation. No abscess.

ASSESSMENT:
Acute uncomplicated appendicitis with localized peritonitis.

PLAN:
1. Strict NPO status
2. IV fluid resuscitation — Normal Saline 1000 mL bolus, then 125 mL/hr
3. Pain & symptom control: Morphine 4 mg IV, Ondansetron 4 mg IV
4. Pre-operative IV antibiotics: Piperacillin/Tazobactam 3.375 g IV initiated
5. Emergent General Surgery consultation — Dr. Anderson notified
6. Consented for urgent laparoscopic appendectomy
7. Pre-op blood bank type and screen verified

DISPOSITION: Admitted to Surgical Service for immediate OR transfer.

Electronically signed by: Dr. Sarah Mitchell, MD
Date: January 14, 2025`,
            versions: [
                { version: 1, date: '2025-01-14T02:15:00', user: 'James Rodriguez, RN', action: 'Uploaded triage & MD note' },
                { version: 2, date: '2025-01-14T02:17:45', user: 'System (NLP v2.1)', action: 'Completed simulated NLP extraction' }
            ]
        },
        {
            id: 'NOTE-004',
            title: 'Scanned Pulmonary Follow-up (Simulated OCR)',
            patientRef: 'PT-2024-0445',
            userId: 'USR-001',
            authorName: 'Dr. Sarah Mitchell',
            fileType: 'pdf',
            fileSize: '245 KB',
            status: 'needs-review',
            reviewStatus: 'pending',
            uploadDate: '2025-01-14T09:00:00',
            analyzedDate: null,
            ocrConfidence: 72,
            tags: ['pulmonology', 'follow-up', 'scanned-pdf'],
            noteText: `[SCANNED DOCUMENT — OCR CONFIDENCE 72% (BELOW 80% THRESHOLD)]
DATE: 2025-01-14 | PATIENT: PT-2024-0445
CLINIC: PULMONARY & SLEEP MEDICINE

CHIEF COMPLAINT: Follow-up for severe asthma and persistent nocturnal cough.
HPI: Pt reports 3 exacerbations in past 6 mos. Uses Albuterol MDI 4-6x weekly.
MEDS: Fluticasone/Salmeterol 250/50 mcg BID, Montelukast 10mg QHS, Albuterol PRN.
ALLERGIES: Aspirin (causes bronchospasm — Samter's triad suspect).
EXAM: Wheezing noted bilaterally at lung bases. FEV1 64% predicted.
PLAN: Step up to high-dose ICS-LABA. Add tiotropium Respimat. Allergy referral.`,
            versions: [
                { version: 1, date: '2025-01-14T09:00:00', user: 'Dr. Sarah Mitchell', action: 'Uploaded scanned PDF with OCR review flag' }
            ]
        },
        {
            id: 'NOTE-005',
            title: 'Pediatric Well-Child Examination — 4 Year Visit',
            patientRef: 'PT-2025-0102',
            userId: 'USR-006',
            authorName: 'Lisa Park, CPT',
            fileType: 'docx',
            fileSize: '18.3 KB',
            status: 'processing',
            reviewStatus: 'pending',
            uploadDate: '2025-01-14T11:30:00',
            analyzedDate: null,
            ocrConfidence: null,
            tags: ['pediatrics', 'well-child', 'vaccination'],
            noteText: `PEDIATRIC WELL-CHILD EXAMINATION (4-YEAR VISIT)
Patient ID: PT-2025-0102
Developmental milestones met. Normal speech and motor development.
Immunizations: DTaP, IPV, MMR, Varicella boosters administered.
Dietary and sleep guidance provided. Vision and hearing screenings passed.`,
            versions: [
                { version: 1, date: '2025-01-14T11:30:00', user: 'Lisa Park, CPT', action: 'Uploaded DOCX file (queue processing)' }
            ]
        },
        {
            id: 'NOTE-006',
            title: 'Orthopedic Evaluation — Chronic Shoulder Pain',
            patientRef: 'PT-2024-0667',
            userId: 'USR-001',
            authorName: 'Dr. Sarah Mitchell',
            fileType: 'txt',
            fileSize: '5.1 KB',
            status: 'uploaded',
            reviewStatus: 'pending',
            uploadDate: '2025-01-14T13:45:00',
            analyzedDate: null,
            ocrConfidence: null,
            tags: ['orthopedics', 'joint-pain'],
            noteText: `ORTHOPEDIC ASSESSMENT
Date: January 14, 2025
Patient: [PT-2024-0667]

CHIEF COMPLAINT: Right shoulder pain for 3 months.
HPI: 55-year-old right-hand dominant male with progressive right shoulder pain. Pain is worse with overhead activities. Denies trauma. Denies numbness or tingling.
EXAM: Limited ROM right shoulder. Positive Neer sign. Positive Hawkins test. Strength 4/5 supraspinatus.
ASSESSMENT: Right shoulder impingement syndrome, possible rotator cuff tear.
PLAN: MRI right shoulder ordered. Physical therapy referral. Naproxen 500mg BID with food. Follow up with MRI results.`,
            versions: [
                { version: 1, date: '2025-01-14T13:45:00', user: 'Dr. Sarah Mitchell', action: 'Uploaded text file awaiting analysis' }
            ]
        },
        {
            id: 'NOTE-007',
            title: 'Psychiatric Intake & Mental Health Screen',
            patientRef: 'PT-2024-0890',
            userId: 'USR-004',
            authorName: 'Dr. Emily Chen',
            fileType: 'txt',
            fileSize: '4.8 KB',
            status: 'failed',
            reviewStatus: 'pending',
            uploadDate: '2025-01-11T16:00:00',
            analyzedDate: null,
            ocrConfidence: null,
            tags: ['psychiatry', 'timeout-simulation'],
            noteText: `[Analysis Failed Simulation: Worker timed out during complex entity disambiguation. Please retry analysis.]`,
            versions: [
                { version: 1, date: '2025-01-11T16:00:00', user: 'Dr. Emily Chen', action: 'Uploaded text file' },
                { version: 2, date: '2025-01-11T16:02:10', user: 'System', action: 'Processing error: worker timeout (simulated)' }
            ]
        }
    ],

    // ===== ANALYSIS RESULTS (STRUCTURED OUTPUT) =====
    analysisResults: {
        'NOTE-001': {
            id: 'ANL-001',
            noteId: 'NOTE-001',
            modelVersion: 'Demo rule-based analyser',
            processingTime: '2.15 seconds',
            overallConfidence: 0.91,
            analyzedDate: '2025-01-12T10:32:15',
            summary: {
                chiefComplaint: 'Annual physical examination. Occasional headaches (2-3 times/week for 2 months). Mild afternoon fatigue.',
                keyFindings: [
                    'Blood pressure borderline elevated (138/82 mmHg)',
                    'HbA1c above clinical target at 7.2% (target <7.0%)',
                    'Fasting glucose elevated at 142 mg/dL',
                    'LDL cholesterol above target at 112 mg/dL (target <100 mg/dL)',
                    'Triglycerides elevated at 190 mg/dL',
                    'eGFR mildly reduced (72 mL/min)',
                    'BMI 27.8 kg/m2 (overweight category)'
                ],
                diagnoses: 'Essential Hypertension (borderline controlled), Type 2 Diabetes Mellitus (suboptimally controlled), Hyperlipidemia, Tension headaches',
                medications: 'Lisinopril 20mg PO daily, Metformin 1000mg PO BID, Atorvastatin 40mg PO daily, Aspirin 81mg PO daily, Acetaminophen 500mg PO PRN',
                treatmentPlan: 'Continue current medications with clinical monitoring. Reinforce dietary modifications (DASH diet). Recheck BP in 4 weeks. Repeat HbA1c in 3 months. Referral for screening colonoscopy. Sleep hygiene counseling.'
            },
            entities: [
                // Diagnoses
                { id: 'ENT-001', type: 'diagnosis', value: 'Essential Hypertension', context: 'current', negated: false, uncertain: false, confidence: 0.96, sourceSnippet: 'Essential Hypertension — diagnosed 2018', status: 'accepted', familyMember: null },
                { id: 'ENT-002', type: 'diagnosis', value: 'Type 2 Diabetes Mellitus', context: 'current', negated: false, uncertain: false, confidence: 0.97, sourceSnippet: 'Type 2 Diabetes Mellitus — diagnosed 2020', status: 'accepted', familyMember: null },
                { id: 'ENT-003', type: 'diagnosis', value: 'Hyperlipidemia', context: 'current', negated: false, uncertain: false, confidence: 0.94, sourceSnippet: 'Hyperlipidemia — diagnosed 2019', status: 'accepted', familyMember: null },
                { id: 'ENT-004', type: 'diagnosis', value: 'Tension headaches', context: 'current', negated: false, uncertain: false, confidence: 0.82, sourceSnippet: 'occasional tension-type headaches', status: 'accepted', familyMember: null },
                { id: 'ENT-005', type: 'diagnosis', value: 'Breast cancer', context: 'historical', negated: false, uncertain: false, confidence: 0.93, sourceSnippet: 'Mother: Breast cancer (diagnosed age 62)', status: 'accepted', familyMember: 'Mother' },
                { id: 'ENT-006', type: 'diagnosis', value: 'Myocardial infarction', context: 'historical', negated: false, uncertain: false, confidence: 0.91, sourceSnippet: 'Father: Myocardial infarction (age 65, deceased)', status: 'accepted', familyMember: 'Father' },

                // Medications
                { id: 'ENT-007', type: 'medication', value: 'Lisinopril', dose: '20 mg', route: 'PO', frequency: 'daily', duration: 'Ongoing', confidence: 0.98, sourceSnippet: 'Lisinopril 20 mg PO daily', status: 'accepted', familyMember: null },
                { id: 'ENT-008', type: 'medication', value: 'Metformin', dose: '1000 mg', route: 'PO', frequency: 'twice daily', duration: 'Ongoing', confidence: 0.98, sourceSnippet: 'Metformin 1000 mg PO twice daily', status: 'accepted', familyMember: null },
                { id: 'ENT-009', type: 'medication', value: 'Atorvastatin', dose: '40 mg', route: 'PO', frequency: 'daily at bedtime', duration: 'Ongoing', confidence: 0.97, sourceSnippet: 'Atorvastatin 40 mg PO daily at bedtime', status: 'accepted', familyMember: null },
                { id: 'ENT-010', type: 'medication', value: 'Aspirin', dose: '81 mg', route: 'PO', frequency: 'daily', duration: 'Ongoing', confidence: 0.95, sourceSnippet: 'Aspirin 81 mg PO daily', status: 'accepted', familyMember: null },
                { id: 'ENT-011', type: 'medication', value: 'Acetaminophen', dose: '500 mg', route: 'PO', frequency: 'PRN', duration: 'As needed', confidence: 0.94, sourceSnippet: 'Acetaminophen 500 mg PO PRN for headaches', status: 'accepted', familyMember: null },

                // Allergies
                { id: 'ENT-012', type: 'allergy', value: 'Penicillin', reaction: 'Rash and hives', confidence: 0.98, sourceSnippet: 'Penicillin — causes rash and hives', status: 'accepted', familyMember: null },
                { id: 'ENT-013', type: 'allergy', value: 'Sulfa drugs', reaction: 'Severe GI upset and nausea', confidence: 0.95, sourceSnippet: 'Sulfa drugs — causes severe GI upset', status: 'accepted', familyMember: null },

                // Symptoms & Contextual Findings
                { id: 'ENT-014', type: 'symptom', value: 'Tension headaches', context: 'current', negated: false, uncertain: false, confidence: 0.89, sourceSnippet: 'occasional headaches over the past 2 months', status: 'accepted', familyMember: null },
                { id: 'ENT-015', type: 'symptom', value: 'Afternoon fatigue', context: 'current', negated: false, uncertain: false, confidence: 0.85, sourceSnippet: 'mild fatigue in the afternoons', status: 'accepted', familyMember: null },
                { id: 'ENT-016', type: 'symptom', value: 'Chest pain', context: 'current', negated: true, uncertain: false, confidence: 0.94, sourceSnippet: 'Denies chest pain, palpitations, or edema', status: 'accepted', familyMember: null },
                { id: 'ENT-017', type: 'symptom', value: 'Shortness of breath', context: 'current', negated: true, uncertain: false, confidence: 0.93, sourceSnippet: 'Denies cough, shortness of breath, or wheezing', status: 'accepted', familyMember: null },
                { id: 'ENT-018', type: 'symptom', value: 'Right knee stiffness', context: 'current', negated: false, uncertain: false, confidence: 0.81, sourceSnippet: 'Occasional right knee stiffness', status: 'accepted', familyMember: null },

                // Lab Values
                { id: 'ENT-019', type: 'lab', value: 'HbA1c', result: '7.2%', reference: '<7.0%', abnormal: true, confidence: 0.98, sourceSnippet: 'HbA1c: 7.2% (target <7.0%)', status: 'accepted', familyMember: null },
                { id: 'ENT-020', type: 'lab', value: 'Fasting Glucose', result: '142 mg/dL', reference: '70-100 mg/dL', abnormal: true, confidence: 0.97, sourceSnippet: 'Fasting Glucose: 142 mg/dL (elevated)', status: 'accepted', familyMember: null },
                { id: 'ENT-021', type: 'lab', value: 'LDL Cholesterol', result: '112 mg/dL', reference: '<100 mg/dL', abnormal: true, confidence: 0.96, sourceSnippet: 'LDL: 112 mg/dL (target <100 mg/dL)', status: 'accepted', familyMember: null },
                { id: 'ENT-022', type: 'lab', value: 'Triglycerides', result: '190 mg/dL', reference: '<150 mg/dL', abnormal: true, confidence: 0.96, sourceSnippet: 'Triglycerides: 190 mg/dL (elevated)', status: 'accepted', familyMember: null },
                { id: 'ENT-023', type: 'lab', value: 'eGFR', result: '72 mL/min', reference: '>90 mL/min', abnormal: true, confidence: 0.95, sourceSnippet: 'eGFR: 72 mL/min (mildly reduced)', status: 'accepted', familyMember: null },

                // Procedures
                { id: 'ENT-024', type: 'procedure', value: 'Appendectomy', context: 'historical', date: '2005', confidence: 0.95, sourceSnippet: 'Appendectomy — 2005', status: 'accepted', familyMember: null },
                { id: 'ENT-025', type: 'procedure', value: 'Right knee arthroscopy', context: 'historical', date: '2015', confidence: 0.94, sourceSnippet: 'Right knee arthroscopy — 2015', status: 'accepted', familyMember: null },

                // Social History
                { id: 'ENT-026', type: 'social', value: 'Non-smoker', confidence: 0.97, sourceSnippet: 'Non-smoker', status: 'accepted', familyMember: null },
                { id: 'ENT-027', type: 'social', value: 'Alcohol use (1-2 drinks/week)', confidence: 0.91, sourceSnippet: 'Occasional alcohol use (1-2 drinks per week)', status: 'accepted', familyMember: null },

                // Orders / Referrals / Follow-up
                { id: 'ENT-028', type: 'referral', value: 'Screening colonoscopy referral', confidence: 0.90, sourceSnippet: 'Referral placed for colonoscopy', status: 'accepted', familyMember: null },
                { id: 'ENT-029', type: 'follow-up', value: 'Return in 3 months for DM and BP management', confidence: 0.92, sourceSnippet: 'Return in 3 months for diabetes and blood pressure management', status: 'accepted', familyMember: null }
            ],
            criticalAlerts: [
                { type: 'allergy', severity: 'high', title: 'Drug Allergy Alert: Penicillin', message: 'Patient has documented severe allergy to Penicillin (causes rash and hives). Avoid beta-lactam antibiotics.', entityId: 'ENT-012' },
                { type: 'lab', severity: 'medium', title: 'Suboptimal Glycemic Control', message: 'HbA1c 7.2% and Fasting Glucose 142 mg/dL exceed target thresholds. Consider medication titration or lifestyle review.', entityId: 'ENT-019' },
                { type: 'lab', severity: 'medium', title: 'Mild Renal Impairment', message: 'eGFR is 72 mL/min. Monitor renal panel every 6 months while prescribing ACE inhibitors (Lisinopril) and Metformin.', entityId: 'ENT-023' },
                { type: 'lab', severity: 'low', title: 'Dyslipidemia Target Not Met', message: 'LDL is 112 mg/dL (target <100 mg/dL for diabetic patients). Lipid profile recheck in 3 months recommended.', entityId: 'ENT-021' }
            ]
        },
        'NOTE-002': {
            id: 'ANL-002',
            noteId: 'NOTE-002',
            modelVersion: 'Demo rule-based analyser',
            processingTime: '1.87 seconds',
            overallConfidence: 0.86,
            analyzedDate: '2025-01-13T14:22:30',
            summary: {
                chiefComplaint: 'Intermittent substernal chest pain and new-onset exertional shortness of breath for 3 weeks.',
                keyFindings: [
                    'Exertional substernal pressure lasting 5-10 minutes, relieved by rest',
                    'Elevated blood pressure (148/92 mmHg) — new hypertension',
                    'Obesity with BMI of 33.5 kg/m2',
                    'Trace bilateral ankle edema',
                    'Normal sinus rhythm on ECG; troponin negative x2',
                    'Mild cardiomegaly on chest radiograph',
                    'Strong family history of premature CAD (father CABG at 58)'
                ],
                diagnoses: 'Exertional chest pain (rule out Angina Pectoris / CAD), Essential Hypertension (new diagnosis), Obesity, GERD',
                medications: 'Omeprazole 20mg PO daily, Ibuprofen 400mg PO PRN (caution advised), Amlodipine 5mg PO daily (new prescription)',
                treatmentPlan: 'Urgent exercise stress echocardiogram within 1 week. Initiate Amlodipine 5mg. Discontinue regular NSAID use. Fasting lipid panel. Cardiology follow-up in 2 weeks.'
            },
            entities: [
                { id: 'ENT-101', type: 'diagnosis', value: 'Angina pectoris / Exertional chest pain', context: 'current', negated: false, uncertain: true, confidence: 0.79, sourceSnippet: 'concerning for possible angina given risk factors', status: 'pending', familyMember: null },
                { id: 'ENT-102', type: 'diagnosis', value: 'Essential Hypertension (New)', context: 'current', negated: false, uncertain: false, confidence: 0.92, sourceSnippet: 'New hypertension — BP 148/92', status: 'pending', familyMember: null },
                { id: 'ENT-103', type: 'diagnosis', value: 'Obesity (Class I)', context: 'current', negated: false, uncertain: false, confidence: 0.96, sourceSnippet: 'Obesity — BMI 33.5', status: 'accepted', familyMember: null },
                { id: 'ENT-104', type: 'diagnosis', value: 'GERD', context: 'current', negated: false, uncertain: false, confidence: 0.94, sourceSnippet: 'GERD — managed with omeprazole', status: 'accepted', familyMember: null },
                { id: 'ENT-105', type: 'diagnosis', value: 'Coronary artery disease (CABG)', context: 'historical', negated: false, uncertain: false, confidence: 0.92, sourceSnippet: 'Father: Coronary artery disease, CABG at age 58', status: 'accepted', familyMember: 'Father' },
                { id: 'ENT-106', type: 'medication', value: 'Omeprazole', dose: '20 mg', route: 'PO', frequency: 'daily', duration: 'Ongoing', confidence: 0.97, sourceSnippet: 'Omeprazole 20 mg PO daily', status: 'accepted', familyMember: null },
                { id: 'ENT-107', type: 'medication', value: 'Ibuprofen', dose: '400 mg', route: 'PO', frequency: 'PRN (3-4x/week)', duration: 'Chronic', confidence: 0.95, sourceSnippet: 'Ibuprofen 400 mg PO PRN', status: 'pending', familyMember: null },
                { id: 'ENT-108', type: 'medication', value: 'Amlodipine', dose: '5 mg', route: 'PO', frequency: 'daily', duration: 'New prescription', confidence: 0.93, sourceSnippet: 'Start Amlodipine 5 mg PO daily', status: 'pending', familyMember: null },
                { id: 'ENT-109', type: 'allergy', value: 'No known drug allergies (NKDA)', reaction: 'None', confidence: 0.98, sourceSnippet: 'No known drug allergies (NKDA)', status: 'accepted', familyMember: null },
                { id: 'ENT-110', type: 'symptom', value: 'Substernal chest pressure', context: 'current', negated: false, uncertain: false, confidence: 0.93, sourceSnippet: 'substernal pressure, non-radiating, lasting 5-10 minutes', status: 'accepted', familyMember: null },
                { id: 'ENT-111', type: 'symptom', value: 'Dyspnea on exertion', context: 'current', negated: false, uncertain: false, confidence: 0.91, sourceSnippet: 'new-onset dyspnea on exertion', status: 'accepted', familyMember: null },
                { id: 'ENT-112', type: 'symptom', value: 'Resting chest pain', context: 'current', negated: true, uncertain: false, confidence: 0.95, sourceSnippet: 'Denies chest pain at rest, orthopnea, or PND', status: 'accepted', familyMember: null },
                { id: 'ENT-113', type: 'symptom', value: 'Syncope', context: 'current', negated: true, uncertain: false, confidence: 0.94, sourceSnippet: 'No syncope or presyncope', status: 'accepted', familyMember: null },
                { id: 'ENT-114', type: 'procedure', value: 'Cholecystectomy', context: 'historical', date: '2019', confidence: 0.95, sourceSnippet: 'Cholecystectomy — 2019', status: 'accepted', familyMember: null },
                { id: 'ENT-115', type: 'social', value: 'Former smoker (quit 5y ago, 10 pack-yrs)', confidence: 0.94, sourceSnippet: 'Former smoker (quit 5 years ago, 10 pack-year history)', status: 'accepted', familyMember: null },
                { id: 'ENT-116', type: 'lab', value: 'Troponin', result: 'Negative x2', reference: 'Negative', abnormal: false, confidence: 0.98, sourceSnippet: 'Troponin: Negative x2', status: 'accepted', familyMember: null },
                { id: 'ENT-117', type: 'referral', value: 'Exercise stress echocardiogram', confidence: 0.92, sourceSnippet: 'Schedule exercise stress echocardiogram within 1 week', status: 'pending', familyMember: null },
                { id: 'ENT-118', type: 'follow-up', value: 'Follow-up in 2 weeks with stress echo results', confidence: 0.90, sourceSnippet: 'Return for follow-up in 2 weeks with stress echo results', status: 'pending', familyMember: null }
            ],
            criticalAlerts: [
                { type: 'diagnosis', severity: 'high', title: 'High Cardiovascular Risk / Suspected Angina', message: 'Exertional substernal pressure with premature CAD family history and smoking history. Urgent stress echocardiogram ordered.', entityId: 'ENT-101' },
                { type: 'medication', severity: 'medium', title: 'Medication Conflict: Chronic NSAID & Hypertension', message: 'Frequent Ibuprofen use can elevate blood pressure and counteract antihypertensive therapy. Advise transition to Acetaminophen.', entityId: 'ENT-107' },
                { type: 'vital', severity: 'medium', title: 'Stage 2 Hypertension Identified', message: 'Blood pressure 148/92 mmHg confirmed today. Amlodipine initiated.', entityId: 'ENT-102' }
            ]
        },
        'NOTE-003': {
            id: 'ANL-003',
            noteId: 'NOTE-003',
            modelVersion: 'Demo rule-based analyser',
            processingTime: '1.52 seconds',
            overallConfidence: 0.92,
            analyzedDate: '2025-01-14T02:17:45',
            summary: {
                chiefComplaint: 'Acute onset of severe right lower quadrant abdominal pain and vomiting for 6 hours.',
                keyFindings: [
                    'Severe RLQ abdominal pain rated 8/10, worsening with movement',
                    'Positive McBurney sign, positive Rovsing sign, rebound tenderness and guarding',
                    'Low-grade fever 100.8 F (38.2 C), tachycardia HR 102 bpm',
                    'Leukocytosis with WBC 14,200/uL and elevated CRP 48 mg/L',
                    'Contrast CT confirmed acute appendicitis (11 mm dilated appendix)',
                    'Urine hCG negative (pregnancy ruled out)'
                ],
                diagnoses: 'Acute uncomplicated appendicitis with localized peritonitis',
                medications: 'Morphine 4mg IV, Ondansetron 4mg IV, Piperacillin/Tazobactam 3.375g IV, Oral contraceptives (home med)',
                treatmentPlan: 'Strict NPO. IV hydration. Immediate surgical consultation. Patient consented for emergency laparoscopic appendectomy.'
            },
            entities: [
                { id: 'ENT-201', type: 'diagnosis', value: 'Acute appendicitis', context: 'current', negated: false, uncertain: false, confidence: 0.98, sourceSnippet: 'Acute appendicitis with periappendiceal fat stranding', status: 'accepted', familyMember: null },
                { id: 'ENT-202', type: 'symptom', value: 'Severe RLQ abdominal pain', context: 'current', negated: false, uncertain: false, confidence: 0.97, sourceSnippet: 'severe right lower quadrant abdominal pain', status: 'accepted', familyMember: null },
                { id: 'ENT-203', type: 'symptom', value: 'Vomiting', context: 'current', negated: false, uncertain: false, confidence: 0.95, sourceSnippet: '3 episodes of non-bloody, non-bilious vomiting', status: 'accepted', familyMember: null },
                { id: 'ENT-204', type: 'symptom', value: 'Diarrhea', context: 'current', negated: true, uncertain: false, confidence: 0.96, sourceSnippet: 'Denies diarrhea', status: 'accepted', familyMember: null },
                { id: 'ENT-205', type: 'symptom', value: 'Vaginal bleeding', context: 'current', negated: true, uncertain: false, confidence: 0.95, sourceSnippet: 'Denies vaginal bleeding or discharge', status: 'accepted', familyMember: null },
                { id: 'ENT-206', type: 'medication', value: 'Morphine', dose: '4 mg', route: 'IV', frequency: 'PRN pain', duration: 'Acute ED', confidence: 0.97, sourceSnippet: 'Morphine 4 mg IV', status: 'accepted', familyMember: null },
                { id: 'ENT-207', type: 'medication', value: 'Ondansetron', dose: '4 mg', route: 'IV', frequency: 'PRN nausea', duration: 'Acute ED', confidence: 0.96, sourceSnippet: 'Ondansetron 4 mg IV for nausea', status: 'accepted', familyMember: null },
                { id: 'ENT-208', type: 'medication', value: 'Piperacillin/Tazobactam', dose: '3.375 g', route: 'IV', frequency: 'pre-op dose', duration: 'Pre-operative', confidence: 0.94, sourceSnippet: 'Piperacillin/Tazobactam 3.375 g IV started', status: 'accepted', familyMember: null },
                { id: 'ENT-209', type: 'allergy', value: 'Codeine', reaction: 'Severe nausea and vomiting', confidence: 0.97, sourceSnippet: 'Codeine — causes severe nausea and vomiting', status: 'accepted', familyMember: null },
                { id: 'ENT-210', type: 'lab', value: 'WBC', result: '14,200/uL', reference: '4,500-11,000/uL', abnormal: true, confidence: 0.98, sourceSnippet: 'WBC: 14,200/uL (elevated, leukocytosis)', status: 'accepted', familyMember: null },
                { id: 'ENT-211', type: 'lab', value: 'CRP', result: '48 mg/L', reference: '<10 mg/L', abnormal: true, confidence: 0.96, sourceSnippet: 'CRP: 48 mg/L (elevated inflammatory marker)', status: 'accepted', familyMember: null },
                { id: 'ENT-212', type: 'lab', value: 'Urine hCG', result: 'Negative', reference: 'Negative', abnormal: false, confidence: 0.99, sourceSnippet: 'Urine hCG: Negative (pregnancy ruled out)', status: 'accepted', familyMember: null },
                { id: 'ENT-213', type: 'procedure', value: 'Laparoscopic appendectomy', context: 'planned', date: 'Immediate', confidence: 0.96, sourceSnippet: 'consented for urgent laparoscopic appendectomy', status: 'accepted', familyMember: null }
            ],
            criticalAlerts: [
                { type: 'diagnosis', severity: 'critical', title: 'Surgical Emergency: Acute Appendicitis', message: 'CT confirms acute appendicitis with localized peritoneal signs. Urgent laparoscopic appendectomy scheduled.', entityId: 'ENT-201' },
                { type: 'allergy', severity: 'high', title: 'Drug Allergy: Codeine', message: 'Patient suffers severe nausea/vomiting with Codeine. Opioid post-op orders must avoid codeine derivatives.', entityId: 'ENT-209' },
                { type: 'lab', severity: 'medium', title: 'Acute Leukocytosis & Inflammatory Response', message: 'WBC 14,200/uL with CRP 48 mg/L consistent with acute intra-abdominal infectious etiology.', entityId: 'ENT-210' }
            ]
        }
    },

    // ===== FORUM THREADS =====
    forumThreads: [
        {
            id: 'THR-001',
            title: 'Standardizing clinical note documentation for higher NLP extraction fidelity',
            category: 'Best Practices',
            tags: ['documentation', 'standards', 'nlp-accuracy'],
            authorId: 'USR-001',
            authorName: 'Dr. Sarah Mitchell',
            authorRole: 'provider',
            createdDate: '2025-01-10T09:00:00',
            lastActivity: '2025-01-14T11:30:00',
            replyCount: 3,
            viewCount: 156,
            isFollowing: true,
            isPinned: true,
            status: 'open',
            excerpt: 'Colleagues, I wanted to open a discussion on standardizing our note headers and negation conventions to improve entity parsing accuracy...'
        },
        {
            id: 'THR-002',
            title: 'Interpreting NLP confidence scores below 85%: when should clinicians intervene?',
            category: 'Analysis Help',
            tags: ['nlp', 'confidence', 'clinical-review'],
            authorId: 'USR-004',
            authorName: 'Dr. Emily Chen',
            authorRole: 'provider',
            createdDate: '2025-01-11T14:30:00',
            lastActivity: '2025-01-13T16:00:00',
            replyCount: 5,
            viewCount: 92,
            isFollowing: false,
            isPinned: false,
            status: 'open',
            excerpt: 'How are departments establishing review thresholds? For cardiology notes with ambiguous negation, manual verification is critical.'
        },
        {
            id: 'THR-003',
            title: 'Feature discussion: batch upload and bulk validation for triage nursing notes',
            category: 'Feature Requests',
            tags: ['bulk-upload', 'nursing', 'workflow'],
            authorId: 'USR-002',
            authorName: 'James Rodriguez, RN',
            authorRole: 'staff',
            createdDate: '2025-01-08T11:00:00',
            lastActivity: '2025-01-12T09:45:00',
            replyCount: 4,
            viewCount: 71,
            isFollowing: true,
            isPinned: false,
            status: 'open',
            excerpt: 'In acute care settings, processing up to 20 triage notes simultaneously with automatic flagging would save significant time.'
        },
        {
            id: 'THR-004',
            title: 'Proper handling of family history vs patient diagnoses in NLP summaries',
            category: 'Analysis Help',
            tags: ['family-history', 'nlp', 'safety'],
            authorId: 'USR-001',
            authorName: 'Dr. Sarah Mitchell',
            authorRole: 'provider',
            createdDate: '2025-01-05T16:20:00',
            lastActivity: '2025-01-09T14:00:00',
            replyCount: 7,
            viewCount: 203,
            isFollowing: false,
            isPinned: false,
            status: 'open',
            excerpt: 'Crucial verification point: ensure maternal breast cancer is not misclassified as the primary patient active diagnosis.'
        },
        {
            id: 'THR-005',
            title: 'Quality review template sharing: monthly departmental audits',
            category: 'Reports',
            tags: ['reports', 'quality-assurance', 'audit'],
            authorId: 'USR-006',
            authorName: 'Lisa Park, CPT',
            authorRole: 'staff',
            createdDate: '2025-01-03T10:00:00',
            lastActivity: '2025-01-07T11:30:00',
            replyCount: 2,
            viewCount: 48,
            isFollowing: false,
            isPinned: false,
            status: 'closed',
            excerpt: 'Here is a standardized template for export to CSV/PDF summarizing monthly documentation reviews.'
        }
    ],

    // ===== FORUM POSTS =====
    forumPosts: {
        'THR-001': [
            {
                id: 'POST-001',
                threadId: 'THR-001',
                authorId: 'USR-001',
                authorName: 'Dr. Sarah Mitchell',
                authorRole: 'provider',
                content: 'Colleagues, I wanted to open a discussion on standardizing our note headers and negation conventions to improve entity parsing accuracy.\n\nRecommended practices based on our recent audits:\n1. Consistently employ uppercase section headers (e.g., CHIEF COMPLAINT, PAST MEDICAL HISTORY, MEDICATIONS)\n2. Detail dosage, route, frequency, and duration for every pharmaceutical entity\n3. Use explicit negation terms ("Patient denies chest pain" rather than ambiguous dashes)\n4. Clearly segregate maternal/paternal diagnoses from the personal medical history\n\nWhat other patterns have colleagues observed?',
                createdDate: '2025-01-10T09:00:00',
                editedDate: null,
                isReported: false,
                isHidden: false
            },
            {
                id: 'POST-002',
                threadId: 'THR-001',
                authorId: 'USR-004',
                authorName: 'Dr. Emily Chen',
                authorRole: 'provider',
                content: 'Strongly endorse these guidelines. In cardiology, temporal qualification ("substernal pressure on exertion for 3 weeks, resolving with rest") prevents false positives for acute unheralded myocardial infarction. We should also agree on standard lab unit notations.',
                createdDate: '2025-01-10T10:15:00',
                editedDate: null,
                isReported: false,
                isHidden: false
            },
            {
                id: 'POST-003',
                threadId: 'THR-001',
                authorId: 'USR-002',
                authorName: 'James Rodriguez, RN',
                authorRole: 'staff',
                content: 'From the nursing and triage perspective, standardized templates built directly into the note editor or upload screen would streamline compliance. Looking forward to Phase 2 template integrations.',
                createdDate: '2025-01-10T14:30:00',
                editedDate: '2025-01-10T14:40:00',
                isReported: false,
                isHidden: false
            }
        ],
        'THR-002': [
            {
                id: 'POST-101',
                threadId: 'THR-002',
                authorId: 'USR-004',
                authorName: 'Dr. Emily Chen',
                authorRole: 'provider',
                content: 'I noticed our model flags confidence below 80% as "Needs Review". Should we set higher thresholds (e.g. 85%) for critical oncologic and cardiac diagnoses?',
                createdDate: '2025-01-11T14:30:00',
                editedDate: null,
                isReported: false,
                isHidden: false
            }
        ]
    },

    // ===== USER FEEDBACK =====
    feedback: [
        {
            id: 'FBK-001',
            noteId: 'NOTE-001',
            analysisId: 'ANL-001',
            userId: 'USR-001',
            userName: 'Dr. Sarah Mitchell',
            rating: 5,
            usefulness: 5,
            comment: 'Accurately recognized all 5 chronic diagnoses and correctly parsed negated chest pain without spurious alerts. Identified mother\'s breast cancer properly as family history.',
            corrections: [
                { entityId: 'ENT-004', originalValue: 'Tension headaches', correctedValue: 'Episodic tension-type headache', action: 'edited' }
            ],
            submittedDate: '2025-01-12T11:30:00',
            modelVersion: 'CNAS Phase 1 demo keyword matcher',
            status: 'reviewed'
        },
        {
            id: 'FBK-002',
            noteId: 'NOTE-002',
            analysisId: 'ANL-002',
            userId: 'USR-004',
            userName: 'Dr. Emily Chen',
            rating: 4,
            usefulness: 5,
            comment: 'Angina was properly marked with uncertain context flag. Chronic NSAID conflict alert was particularly helpful.',
            corrections: [
                { entityId: 'ENT-101', originalValue: 'Angina pectoris / Exertional chest pain', correctedValue: 'Suspected Angina Pectoris (Workup in Progress)', action: 'edited' }
            ],
            submittedDate: '2025-01-13T15:00:00',
            modelVersion: 'CNAS Phase 1 demo keyword matcher',
            status: 'pending'
        },
        {
            id: 'FBK-003',
            noteId: 'NOTE-003',
            analysisId: 'ANL-003',
            userId: 'USR-002',
            userName: 'James Rodriguez, RN',
            rating: 5,
            usefulness: 5,
            comment: 'Critical alerts for Codeine allergy and leukocytosis were immediately prominent. Emergency surgical pathway was properly extracted.',
            corrections: [],
            submittedDate: '2025-01-14T08:00:00',
            modelVersion: 'CNAS Phase 1 demo keyword matcher',
            status: 'pending'
        },
        {
            id: 'FBK-004',
            noteId: 'NOTE-002',
            analysisId: 'ANL-002',
            userId: 'USR-002',
            userName: 'James Rodriguez, RN',
            rating: 2,
            usefulness: 2,
            comment: 'Missed the inhaler and the Egyptian brand name of paracetamol.',
            corrections: [
                { originalValue: '(missed)', correctedValue: 'Salbutamol inhaler', category: 'medication', action: 'missed' },
                { originalValue: '(missed)', correctedValue: 'Panadol', category: 'medication', action: 'missed' }
            ],
            submittedDate: '2025-01-15T11:20:00',
            modelVersion: 'CNAS Phase 1 demo keyword matcher',
            status: 'pending'
        }
    ],

    // ===== REPORT TEMPLATES =====
    reportTemplates: [
        {
            id: 'RPT-001',
            name: 'Monthly Departmental Clinical Summary',
            description: 'Comprehensive overview of analyzed notes, top diagnoses, medication patterns, and review completion rates.',
            parameters: ['dateRange', 'departments', 'diagnoses', 'medications'],
            createdBy: 'Dr. Sarah Mitchell',
            createdDate: '2025-01-05',
            lastUsed: '2025-01-12',
            sharedWith: ['Internal Medicine', 'Cardiology']
        },
        {
            id: 'RPT-002',
            name: 'Medication Usage & Potential Interaction Audit',
            description: 'Extracts all prescribed pharmaceuticals, dosage regimens, and flags potential drug-allergy or drug-condition conflicts.',
            parameters: ['dateRange', 'medications', 'conflictTypes'],
            createdBy: 'Dr. Emily Chen',
            createdDate: '2025-01-03',
            lastUsed: '2025-01-10',
            sharedWith: ['Pharmacy Committee', 'Cardiology']
        },
        {
            id: 'RPT-003',
            name: 'Chronic Disease Longitudinal Trends',
            description: 'Aggregates Type 2 Diabetes, Essential Hypertension, and Hyperlipidemia tracking metrics over 90-day intervals.',
            parameters: ['dateRange', 'chronicConditions', 'demographics'],
            createdBy: 'Dr. Sarah Mitchell',
            createdDate: '2024-12-20',
            lastUsed: '2025-01-08',
            sharedWith: ['Quality Assurance Team']
        }
    ],

    // ===== AUDIT LOGS =====
    auditLogs: [
        { id: 'AUD-001', userId: 'USR-001', userName: 'Dr. Sarah Mitchell', action: 'NOTE_UPLOAD', resource: 'NOTE-001', timestamp: '2025-01-12T10:30:00', ip: '192.168.1.104', result: 'success', details: 'Uploaded clinical note: Comprehensive Outpatient Evaluation' },
        { id: 'AUD-002', userId: 'SYSTEM', userName: 'System NLP Service', action: 'ANALYSIS_START', resource: 'NOTE-001', timestamp: '2025-01-12T10:30:05', ip: '127.0.0.1 (internal)', result: 'success', details: 'Simulated NLP pipeline initiated for NOTE-001' },
        { id: 'AUD-003', userId: 'SYSTEM', userName: 'System NLP Service', action: 'ANALYSIS_COMPLETE', resource: 'NOTE-001', timestamp: '2025-01-12T10:32:15', ip: '127.0.0.1 (internal)', result: 'success', details: 'Simulated NLP extraction completed: 29 entities extracted' },
        { id: 'AUD-004', userId: 'USR-001', userName: 'Dr. Sarah Mitchell', action: 'ENTITY_REVIEW', resource: 'ANL-001', timestamp: '2025-01-12T11:15:00', ip: '192.168.1.104', result: 'success', details: 'Reviewed and confirmed 28 entities for NOTE-001' },
        { id: 'AUD-005', userId: 'USR-001', userName: 'Dr. Sarah Mitchell', action: 'FEEDBACK_SUBMIT', resource: 'FBK-001', timestamp: '2025-01-12T11:30:00', ip: '192.168.1.104', result: 'success', details: 'Submitted 5-star validation feedback for analysis ANL-001' },
        { id: 'AUD-006', userId: 'USR-004', userName: 'Dr. Emily Chen', action: 'NOTE_UPLOAD', resource: 'NOTE-002', timestamp: '2025-01-13T14:20:00', ip: '192.168.2.118', result: 'success', details: 'Uploaded cardiology consultation for PT-2024-1234' },
        { id: 'AUD-007', userId: 'USR-004', userName: 'Dr. Emily Chen', action: 'FEEDBACK_SUBMIT', resource: 'FBK-002', timestamp: '2025-01-13T15:00:00', ip: '192.168.2.118', result: 'success', details: 'Submitted correction feedback for ANL-002' },
        { id: 'AUD-008', userId: 'USR-002', userName: 'James Rodriguez, RN', action: 'NOTE_UPLOAD', resource: 'NOTE-003', timestamp: '2025-01-14T02:15:00', ip: '192.168.3.45', result: 'success', details: 'Uploaded acute ED triage and physician note' },
        { id: 'AUD-009', userId: 'USR-003', userName: 'Alex Vance (Admin)', action: 'USER_APPROVE_PENDING', resource: 'USR-005', timestamp: '2025-01-14T09:00:00', ip: '10.0.4.12', result: 'pending', details: 'Provider credential approval pending for Dr. Michael Torres' },
        { id: 'AUD-010', userId: 'USR-003', userName: 'Alex Vance (Admin)', action: 'CONFIG_UPDATE', resource: 'system_settings', timestamp: '2025-01-14T09:30:00', ip: '10.0.4.12', result: 'success', details: 'Enforced 15-minute clinical session inactivity timeout' },
        { id: 'AUD-011', userId: 'USR-003', userName: 'Alex Vance (Admin)', action: 'USER_SUSPEND', resource: 'USR-007', timestamp: '2024-12-20T14:00:00', ip: '10.0.4.12', result: 'success', details: 'Suspended demo account: Dr. Robert Kim (license re-verification pending)' },
        { id: 'AUD-012', userId: 'USR-001', userName: 'Dr. Sarah Mitchell', action: 'AUTH_LOGIN', resource: 'session', timestamp: '2025-01-14T09:30:00', ip: '192.168.1.104', result: 'success', details: 'Successful authentication with MFA confirmation' },
        { id: 'AUD-013', userId: 'USR-002', userName: 'James Rodriguez, RN', action: 'FORUM_POST', resource: 'POST-003', timestamp: '2025-01-10T14:30:00', ip: '192.168.3.45', result: 'success', details: 'Posted reply to thread THR-001' },
        { id: 'AUD-014', userId: 'USR-006', userName: 'Lisa Park, CPT', action: 'NOTE_UPLOAD', resource: 'NOTE-005', timestamp: '2025-01-14T11:30:00', ip: '192.168.4.88', result: 'success', details: 'Uploaded pediatric examination note' },
        { id: 'AUD-015', userId: 'SYSTEM', userName: 'Worker Daemon', action: 'ANALYSIS_FAILED', resource: 'NOTE-007', timestamp: '2025-01-11T16:02:10', ip: '127.0.0.1 (internal)', result: 'failure', details: 'Analysis failed: simulated worker timeout error' }
    ],

    // ===== MODEL VERSIONS =====
    modelVersions: [
        { id: 'MDL-001', version: 'CNAS-NLP-v2.1-demo', status: 'active', releaseDate: '2025-01-01', precision: 0.89, recall: 0.86, f1: 0.875, description: 'Active baseline: advanced negation scoping, family history attribution, and dosage parser' },
        { id: 'MDL-002', version: 'CNAS-NLP-v2.0-demo', status: 'archived', releaseDate: '2024-10-15', precision: 0.83, recall: 0.80, f1: 0.815, description: 'Previous release: basic entity detection and rule-based negation' },
        { id: 'MDL-003', version: 'CNAS-NLP-v1.5-demo', status: 'archived', releaseDate: '2024-07-01', precision: 0.77, recall: 0.74, f1: 0.755, description: 'Initial prototype model: dictionary lookup and regex matching' }
    ],

    // ===== SYSTEM CONFIGURATION =====
    systemConfig: {
        maxFileSize: 25, // MB
        acceptedFileTypes: ['txt', 'docx', 'pdf', 'jpg', 'png'],
        sessionTimeout: 15, // minutes
        dataRetention: 365, // days
        maxLoginAttempts: 5,
        lockoutDuration: 15, // minutes
        passwordMinLength: 8,
        verificationLinkExpiry: 24, // hours
        resetLinkExpiry: 60, // minutes
        maxBulkUpload: 50,
        ocrReviewThreshold: 80, // %
        currentNlpModel: 'CNAS Phase 1 demo keyword matcher',
        criticalAlertsEnabled: true,    // FR-28 alerts for allergies / critical findings
        lowConfidenceThreshold: 70,     // % — entities below this are marked "check" (FR-10)
        ocrEnabled: true,               // FR-16 (simulated in the prototype)
        mlEnabled: false,               // optional scispaCy service (off by default)
        mlServiceUrl: 'http://localhost:5000/analyze',
        phiWarningEnforced: true,
        auditLogRetentionYears: 7
    },

    // ===== APPOINTMENTS (final phase, SRS FR-48 to FR-53) =====
    // Demo working hours used for every active doctor: Sunday to Thursday, 10:00-14:00, 20-minute slots.
    // In the full system each doctor sets their own hours (FR-48).
    doctorSchedule: { days: [0, 1, 2, 3, 4], start: '10:00', end: '14:00', slotMinutes: 20 },
    appointments: [],

    // ===== DEMO MEDICAL DICTIONARY (terms the admin adds from feedback, FR-35) =====
    dictionaryAdditions: [],

    // ===== EHR INTEGRATION STATUS =====
    ehrIntegration: {
        status: 'simulated',
        note: 'Simulated EHR: not connected to a real hospital system (NFR-29)',
        fhirVersion: 'HL7 FHIR R4 (subset)',
        resources: ['Patient', 'Condition', 'MedicationStatement', 'Observation']
    },

    // ===== NOTIFICATION PREFERENCES =====
    notificationPreferences: {
        analysisComplete: true,
        reviewRequired: true,
        forumReplies: true,
        systemAlerts: true,
        weeklyDigest: false,
        phiSafetyAlerts: true
    }
};

// Make available in browser global scope
if (typeof window !== 'undefined') {
    window.MOCK_DATA = MOCK_DATA;
}
