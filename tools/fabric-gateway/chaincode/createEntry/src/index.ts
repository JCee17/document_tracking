import { Context, Contract } from 'fabric-contract-api';

interface LedgerEntry {
  entryId: string;
  timestamp: string;
  document_id: number;
  files: string[];
  files_hash: string;
  meta: { [k: string]: any };
  entry_hash: string;
}

export class CreateEntryContract extends Contract {
  constructor() {
    super('CreateEntryContract');
  }

  public async InitLedger(ctx: Context) {
    // optional initialization
    return;
  }

  public async CreateEntry(ctx: Context, entryJson: string): Promise<string> {
    const entry: LedgerEntry = JSON.parse(entryJson);
    const key = `ENTRY_${entry.entry_hash}`;

    const exists = await ctx.stub.getState(key);
    if (exists && exists.length > 0) {
      throw new Error('Entry already exists');
    }

    await ctx.stub.putState(key, Buffer.from(JSON.stringify(entry)));
    return key;
  }
}

export default CreateEntryContract;
