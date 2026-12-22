# Backup and recovery requirements (not implemented on WAMP)

Before production, agree RPO/RTO with practices and record recovery owners. Encrypt database, files and backups with managed keys and separate key/backup credentials. Include schema/migrations, reviewed clinical relationships, audit/consent evidence and required application configuration; never put plaintext secrets in backup manifests. Restrict and log administrative access. Evaluate certified backup/storage scope and geography under the HDS deployment review.

Choose bounded backup retention and legal-hold handling with legal/DPO review. Separate backup credentials from application credentials; protect recovery copies from routine application deletion/ransomware. Store keys separately and rehearse recovery if a key or operator is unavailable. Do not claim local WAMP backups are encrypted or compliant.

Test restoration periodically in a private isolated environment with restricted or suitably minimized records. Verify schema, relationships, permissions, audit sequence and consent state; never reconnect restored production data to live AI/email integrations during a drill. Document timing, data integrity, credential replacement, incident containment and sign-off. A successful backup job alone does not demonstrate recoverability.

Database/storage encryption and backup encryption must be verified operationally. Targeted application-level encryption may later protect selected fields, but complicates querying, indexes, key recovery and rotation. No mass column encryption or production backup system is added in this milestone. APP_KEY was not rotated.
