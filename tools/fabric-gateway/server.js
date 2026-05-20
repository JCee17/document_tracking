require('dotenv').config();
const express = require('express');
const bodyParser = require('body-parser');
const { Gateway, Wallets } = require('fabric-network');
const fs = require('fs');
const path = require('path');

const app = express();
app.use(bodyParser.json({ limit: '1mb' }));

// Configuration via environment or .env
const CCP_PATH = process.env.CONNECTION_PROFILE || './connection.json';
const WALLET_PATH = process.env.WALLET_PATH || './wallet';
const USER_ID = process.env.FABRIC_USER || 'appUser';
const CHANNEL_NAME = process.env.CHANNEL_NAME || 'mychannel';
const CHAINCODE_NAME = process.env.CHAINCODE_NAME || 'pnpledger';

async function submitToFabric(entry) {
  // load connection profile
  const ccp = JSON.parse(fs.readFileSync(CCP_PATH, 'utf8'));

  const wallet = await Wallets.newFileSystemWallet(WALLET_PATH);
  const gateway = new Gateway();
  try {
    await gateway.connect(ccp, { wallet, identity: USER_ID, discovery: { enabled: true, asLocalhost: true } });
    const network = await gateway.getNetwork(CHANNEL_NAME);
    const contract = network.getContract(CHAINCODE_NAME);

    // assume chaincode has a transaction 'CreateEntry' that accepts a single JSON string
    const jsonStr = JSON.stringify(entry);
    const tx = contract.createTransaction('CreateEntry');
    const result = await tx.submit(jsonStr);
    await gateway.disconnect();
    return { ok: true, result: result ? result.toString() : null };
  } catch (err) {
    try { await gateway.disconnect(); } catch (e) {}
    return { ok: false, error: err.message || String(err) };
  }
}

// Simple health
app.get('/health', (req, res) => res.json({ ok: true }));

// POST /invoke - body: { entry: {...} }
app.post('/invoke', async (req, res) => {
  const payload = req.body;
  if (!payload || !payload.entry) return res.status(400).json({ error: 'missing entry' });

  try {
    const r = await submitToFabric(payload.entry);
    if (!r.ok) return res.status(500).json({ ok: false, error: r.error });
    return res.json({ ok: true, result: r.result });
  } catch (e) {
    return res.status(500).json({ ok: false, error: e.message || String(e) });
  }
});

const PORT = process.env.PORT || 4000;
app.listen(PORT, () => console.log(`Fabric gateway listening on port ${PORT}`));
