# WHO Child Growth Standards — reference data

Upstream: https://github.com/WorldHealthOrganization/anthro
Pinned revision: b776d8a12b1c97369c748b561159fd2ec4f4db58
Files: data-raw/growthstandards/{len,wei,wfl,wfh,bmi}anthro.txt.
The unmodified reference tables and upstream license are retained here.
SHA256SUMS records the downloaded bytes. No patient information is sent to WHO.

The application's independent LMS implementation uses age in completed days,
730-day length/height conversion (0.7 cm), and linear extension outside ±3 SD
for weight indicators. Biological plausibility is a quality flag, not a diagnosis.
Reference results: upstream README's four anthro_zscores examples.

National classification reference:
https://jdih.kemkes.go.id/storage/documents/pdfs/2020permenkes002.pdf

Clinical rollout requires local clinical review; calculations remain provisional
until an independently assigned bidan/petugas gizi validates the observation.
