# Dependency Map & Execution Order

## Wave 1 — running in parallel (disjoint file areas)

| Stream | Tasks | Area | Depends on |
|---|---|---|---|
| A Storefront | T-0102, T-0103, T-0104, T-0105, T-0106, T-0501, T-0502 | `frontend/` (+ listing resources if needed) | none |
| B Admin/partner panels | T-0101 verify, T-0108, T-0204, T-0401, T-0402, T-0403, T-0404, T-0405 | `backend/resources/views/{admin,partner}`, admin/partner controllers | none |
| C Payments | T-0301 → T-0302 → T-0303; T-0304; T-0305; T-0306 after T-0302/T-0304 | checkout services, payment gateways, product form, storefront checkout | DB migration before services |
| D Contracts | T-0201, T-0202, T-0203, T-0107 | contract services, portal signing, marketer invitations | none |
| E Warranty/vouchers | T-0601, T-0602, T-0603 | warranty, voucher, gift card modules; storefront profile | none |

Shared files (lang files, `routes/admin.php`, `routes/partner.php`) are edited with small targeted edits; conflicts are re-read and retried. Tests run serialised through a file lock because all streams share the `marketplace_test` DB.

## Wave 2 — order once specs arrive

```
Client decisions (EPIC 12 + ambiguities list)
  │
  ├─ T-0901 Category scopes ──► T-0902 Homepage entries ──► T-0709 Cart upsell (Nawy Option)
  │
  ├─ T-0703 Campaign targeting ─┬─► T-0705 Campaign lock & statements
  │   T-0704 Commission base     ├─► T-0706 Vendor popup
  │                               └─► T-0701 Listing opt-in ──► T-0702 Per-category min discount
  │                                          └─► T-0708 Bundles / quantity tiers ──► T-0707 Vendor proposals
  │
  ├─ T-0803 Classified commission split ──► T-0804 Marketer classified list
  │   T-0805 Link commission per section
  │   T-0806 Influencer job scoping
  │   T-0802 Tiered gamification (after T-0805, shares commission engine)
  │   T-0801 Affiliate pool (after T-0802 data model is settled)
  │
  ├─ T-1001 AI provider ──► T-1002 AI writing/translation ──► T-1005 assistant / categorisation / pricing
  │                     └─► T-1003 Image search;  T-1004 Try-on (provider credits)
  │
  └─ T-1101 Trash bin; T-1102 In-store + loyalty; T-0903 / T-0904 FBN fee rules
```

## Parallelism in Wave 2
Independent once unblocked: AI chain, marketer chain, promotions chain, trash bin, FBN fee rules. The promotions and marketer chains both touch the commission engine (`app/Services/Commission*`, `MarketerCampaignService`) and must not run concurrently on those files.
