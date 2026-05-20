CreateEntry Chaincode (TypeScript)

Minimal chaincode that accepts the JSON `entry` payload and writes it keyed by `ENTRY_<entry_hash>`.

Build & package (general steps):

1. Install dependencies:

```bash
cd tools/fabric-gateway/chaincode/createEntry
npm install
```

2. Build TypeScript:

```bash
npm run build
```

3. Package chaincode according to your Fabric distro and install/approve/commit using your Fabric tooling (peer lifecycle chaincode package/install/approve/commit). The exact commands depend on your Fabric network setup.

Chaincode API:
- CreateEntry(entryJson) -> stores the entry; throws if duplicate.

The gateway expects chaincode to expose an invocation that will call `CreateEntry` with the `entry` JSON string.
