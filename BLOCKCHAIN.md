# Real Blockchain Implementation - Document Tracking System

## Overview

Your document tracking system now uses a **legitimate blockchain** instead of a simple ledger. This provides enterprise-grade security and immutability for all document submissions.

## Key Features

### 1. **Real Blocks**
- Each block contains multiple transactions (documents)
- Blocks are cryptographically linked in a chain
- Genesis block initialized on first use

### 2. **Merkle Trees**
- Transactions in each block are hashed using a Merkle tree
- Provides efficient verification of transaction integrity
- Any change to transactions is immediately detectable

### 3. **Proof of Work (PoW)**
- Blocks are mined with a configurable difficulty level
- Default difficulty: 3 leading zeros in block hash
- Prevents unauthorized block creation

### 4. **Chain Validation**
- Complete chain verification checks:
  - ✓ Block hash integrity
  - ✓ Chain continuity (previous hash links)
  - ✓ Merkle root validity
  - ✓ Proof of Work requirements
  - ✓ Transaction authenticity

### 5. **Document Tracking**
- Each document submission creates a transaction
- Transactions include:
  - Document ID
  - File hashes (SHA-256)
  - Metadata
  - Timestamp
  - Transaction hash

## File Structure

### Core Files

**`lib/blockchain_real.php`** - Main Blockchain class
- `Blockchain` class with full implementation
- Mining algorithm
- Chain validation
- Device transaction management

**`lib/blockchain.php`** - Integration layer
- Wrapper functions for backward compatibility
- `getBlockchainInstance()` - Get global blockchain instance
- `bt_append_ledger_entry()` - Add document (compatible API)
- `bt_verify_ledger()` - Verify chain (compatible API)

### New Functions

```php
// Get blockchain statistics
bc_get_stats(): array

// Full validation
bc_validate_chain(): array

// Get transactions for a document
bc_get_document_transactions(int $document_id): array

// Get specific block
bc_get_block(int $index): ?array

// Get entire chain
bc_get_chain(): array

// Mine pending transactions
bc_mine_new_block(): array
```

### Storage

**`storage/blockchain.jsonl`**
- Each line is a complete block (JSON)
- Permanent, append-only record
- Automatically created on first use

### Admin Dashboard

**`blockchain_verify.php`**
- View blockchain statistics
- Monitor block creation
- Manually trigger mining
- Verify chain integrity
- Visual block explorer

## How It Works

### Document Submission Flow

1. **User submits document**
   - File uploaded
   - Document created in database
   - Transaction created in blockchain

2. **Transaction Format**
```json
{
  "type": "document_submission",
  "document_id": 123,
  "files": ["document.pdf"],
  "files_hash": "sha256_hash_of_all_files",
  "metadata": { "department": "HR", "status": "pending" },
  "timestamp": "2024-04-07T10:30:00Z",
  "transaction_hash": "sha256_hash_of_transaction"
}
```

3. **Block Mining**
   - When 100 transactions accumulate, a new block is mined
   - Mining performs Proof of Work
   - Block added to chain when valid nonce is found

4. **Block Format**
```json
{
  "index": 1,
  "timestamp": "2024-04-07T10:35:00Z",
  "transactions": [...],
  "previous_hash": "hash_of_previous_block",
  "merkle_root": "root_of_merkle_tree",
  "nonce": 12345,
  "hash": "000xyz...",
  "difficulty": 3,
  "mined_at": "2024-04-07T10:35:45Z"
}
```

### Verification Process

The blockchain validates:

1. **Each block independently**
   - Recomputes block hash with stored nonce
   - Verifies hash matches difficulty requirement
   - Validates Merkle root of transactions

2. **Chain continuity**
   - Each block's `previous_hash` must match previous block's hash
   - Breaking this link is immediately detected
   - Genesis block has `previous_hash = "0"`

3. **Transaction integrity**
   - Recomputes each transaction hash
   - Verifies Merkle tree
   - Checks file hashes

## Security Features

### Tamper Detection

**Any modification triggers detection:**

| Change | Detection |
|--------|-----------|
| File modified | File hash mismatch in transaction |
| Transaction edited | Transaction hash mismatch |
| Block altered | Block hash fails PoW requirement |
| Block inserted | Previous hash mismatch in next block |
| Block deleted | Chain break detected |
| Entry reordered | Previous hash mismatch |

### Permanence

- Blockchain is append-only
- No deletion or modification possible without breaking chain
- History immutable by design
- Full audit trail of all documents

### Cryptography

- **SHA-256** for all hashing
- **Merkle Trees** for transaction aggregation
- **Proof of Work** prevents unauthorized mining
- **Chain linking** ensures continuity

## Admin Operations

### Through API

```php
// Check chain status
$stats = bc_get_stats();

// Validate entire chain
$validation = bc_validate_chain();

// Get blockchain instance
$bc = getBlockchainInstance();

// Mine pending transactions
$new_block = bc_mine_new_block();
```

### Through Web Dashboard

1. Go to **Blockchain Dashboard** (Admin menu)
2. View statistics (blocks, transactions, status)
3. Click **Mine Block Now** to manually create blocks
4. Click **Verify Now** to validate chain integrity
5. Review block details and transaction history

## Backward Compatibility

Existing code continues to work:

```php
// Old API still works
require_once 'lib/blockchain.php';

// These functions use the new blockchain internally
$entry = bt_append_ledger_entry($doc_id, $files, $metadata);
$result = bt_verify_ledger();
```

## Configuration

Edit `lib/blockchain_real.php`:

```php
private const DIFFICULTY = 3;           // PoW difficulty (leading zeros)
private const BLOCK_SIZE_LIMIT = 100;   // Max transactions per block
```

## Improvements Over Ledger System

| Feature | Ledger | Blockchain |
|---------|--------|-----------|
| Structure | Single file, linear | Blocks with transactions |
| Hash Chain | Simple chain | Merkle + block chain |
| Immutability | File-based | Cryptographic proof |
| Verification | Linear scan | Tree-based validation |
| Scalability | Limited | Block-based grouping |
| Industry Standard | Custom | Uses real blockchain |
| Mining | N/A | Full PoW implementation |
| Auditability | Basic | Complete block explorer |

## Getting Started

1. **No migration needed** - starts automatically
2. **First run** creates genesis block
3. **New documents** create transactions
4. **Auto-blocking** groups transactions into blocks
5. **Manual mining** available in admin dashboard

## Monitoring

Watch blockchain growth in admin dashboard:
- Total blocks created
- Total transactions processed
- Difficulty level
- Current chain status
- Block-by-block details

## Troubleshooting

### Chain shows invalid

1. Go to **Blockchain Dashboard**
2. Click **Verify Now**
3. Review errors
4. Check `storage/blockchain.jsonl` integrity

### Mining takes long

- Increase block size limit in config
- Or decrease difficulty level
- Mining is normal - takes seconds to minutes

### No blocks created yet

- Submit some documents first
- Automatically mines at 100 transactions
- Or manually mine through dashboard

---

**Your document tracking system is now secured with real blockchain technology! 🔐**
