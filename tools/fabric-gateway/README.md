PNP Fabric Gateway
===================

Minimal Express gateway that uses Hyperledger Fabric Node SDK (fabric-network) to submit ledger entries.

Quick start
-----------

1. Install dependencies:

```bash
cd tools/fabric-gateway
npm install
```

2. Prepare Fabric connection profile and wallet (see Fabric docs). Place `connection.json` next to `server.js` or set `CONNECTION_PROFILE`.

3. Set environment variables (example using .env):

```
PORT=4000
CONNECTION_PROFILE=./connection.json
WALLET_PATH=./wallet
FABRIC_USER=appUser
CHANNEL_NAME=mychannel
CHAINCODE_NAME=pnpledger
```

4. Start the gateway:

```bash
npm start
```

PHP integration
---------------
The PHP app can POST the same entry JSON to `/invoke` on this gateway. The existing `lib/fabric.php` in the project performs a POST by default to the `FABRIC_REST_URL` environment variable; point that to this gateway.

Notes
-----
- This is scaffolding. You must implement a chaincode function (e.g. `CreateEntry`) matching the JSON shape the gateway sends.
- For production, secure the gateway with mTLS or an API key and run it close to your Fabric peers.

Example chaincode
-----------------
A minimal TypeScript chaincode example is included under `chaincode/createEntry`. It exposes a `CreateEntry` transaction that accepts a single JSON string (the `entry`) and stores it at key `ENTRY_<entry_hash>`.

Build the example chaincode and package it according to your Fabric network lifecycle commands. See `chaincode/createEntry/README.md` for build steps.
