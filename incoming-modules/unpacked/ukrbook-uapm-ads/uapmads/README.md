# UA Project Manager Ads for UKRBook

This HumHub module displays campaigns managed centrally in UA Project Manager.
It does not store advertiser records, creatives, campaign dates, payments,
impressions, or clicks in HumHub.

## Placements
- `footer`: horizontal banner below the page content.
- `right`: vertical banner in a fixed desktop rail (screens 1440 px and wider).

The module calls the public UAPM endpoint with `credentials: omit`. UAPM
records impressions and routes banner clicks through its own click tracker.
If UAPM is unavailable or there is no paid, active campaign, no empty ad slot
is displayed and the community continues working normally.

## Requirements
- HumHub 1.19.x.
- UA Project Manager 1.5.27 or newer with the placement-aware advertising API.
- An active UAPM project with slug `ukrbook` and advertising enabled.

## Installation
1. Back up the HumHub database and `protected/modules`.
2. Copy the folder `uapmads` to `protected/modules/uapmads`.
3. In HumHub Administration → Modules, enable **UA Project Manager Ads**.
4. In UAPM, create two campaigns for project `ukrbook`: one with placement
   **Horizontal footer banner**, another with placement **Vertical right rail**.
5. Confirm each payment in UAPM. Only active campaigns inside their date range
   are returned by the public API.

No database migration is required by this HumHub module.

## Configuration
The defaults are in `config.php`:
- `projectSlug`: UAPM project slug (`ukrbook`).
- `endpoint`: UAPM REST endpoint base URL.

If the project slug differs, change only `projectSlug` in this module's
configuration. Do not edit HumHub core files.

## Notes
- The right rail is hidden below 1440 px to avoid covering page content.
- The module does not render ads inside the HumHub administration area.
- Removing or disabling this module does not affect UAPM campaign records or
  payments.
