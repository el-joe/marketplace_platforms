<?php

/*
| Page guide content for the admin, partner (vendor) and marketer panels.
| Keys are route names without the panel prefix; lookup falls back segment by segment to '_default'.
*/

return [
    'admin' => [
        'fbn.removals' => ['title' => 'FBN withdrawals', 'intro' => 'Vendors asking to take their stock back out of Nawy warehouses, with the removal fee for each request.', 'steps' => ['Filter by "Status" or search by request number or vendor.', 'Click "Approve" on a pending request, or "Reject" with a reason.', 'When the goods leave the warehouse, click "Mark completed": the stock is removed and the removal fee is charged.'], 'tips' => ['Pending requests keep the units reserved so they can\'t be sold.', 'The fee is deducted from the vendor\'s next statement or taken from their wallet, as the vendor chose.']],
        'fbn.removals.settings' => ['title' => 'Removal fee settings', 'intro' => 'Set the fee vendors pay to withdraw stock from Nawy warehouses, per country.', 'steps' => ['Find the country and tick "Enabled".', 'Choose the basis: per unit or per request.', 'Enter the amount and an optional minimum per request, then click "Save".'], 'tips' => ['A changed fee applies to new requests only.']],
        'payment-gateways.rules' => ['title' => 'Payment method rules', 'intro' => 'Limit payment methods by what is in the cart: Nawy Options, Global, vendor or celebrity products, and by category.', 'steps' => ['Choose the payment method and product type.', 'Optionally pick a category (covers its sub-categories) and a country.', 'Choose "Block" or "Allow only", then click "Add rule".'], 'tips' => ['Block: one matching cart line hides the method for the whole cart.', 'Allow only: the method shows only when every cart line matches.']],
        'classifieds.listings.edit' => ['title' => 'Edit classified ad', 'intro' => 'Translate a classified ad and change its category.', 'steps' => ['Fill or correct the English and Arabic titles and descriptions.', 'Use "Translate EN → AR" or "Translate AR → EN" to fill the empty language, then review it.', 'Pick the right category and click "Save".'], 'tips' => ['Both titles are required.']],
        '_default' => [
            'title' => 'Admin panel',
            'intro' => 'Manage the Nawy marketplace: catalog, orders, vendors, marketing and platform settings.',
            'steps' => [
                'Find a page from the side menu, or press Ctrl+K and type its name in "Search menu".',
                'Use the filters above a table, then open a row with "View" or "Edit".',
                'Create new records with the "New" or "Add" button at the top of the page.',
            ],
            'tips' => [
                'Fields marked * are required; missing ones are highlighted in red when you save.',
            ],
        ],
        'acquisition-commissions' => [
            'title' => 'Acquisition Commissions',
            'intro' => 'Reward staff who bring new vendors with a commission on those vendors\' sales.',
            'steps' => [
                'Click "Assign agent".',
                'Search for the "Vendor" and pick the admin in "Select Admin Staff".',
                'Enter "Commission Rate (%)", "Duration (months)" and an optional "Start date".',
                'Click "Assign"; the deal appears in the table with its status and "Expires On" date.',
            ],
            'tips' => [
                'Commission is only earned in months the vendor passes "Monthly Min Sales to Activate".',
            ],
        ],
        'activity-log' => [
            'title' => 'Activity Log',
            'intro' => 'An audit trail of every admin, vendor, customer and system action.',
            'steps' => [
                'Filter by "Event", "Causer Type", "Subject Type", "Performed By" or date range.',
                'Click "Apply Filters".',
                'Click "View" on a row to see who did it, when, from which IP, and the old and new values.',
                'Use "Open subject →" to jump to the record that changed.',
            ],
            'tips' => [
                'The log is read-only; it cannot be edited or deleted.',
            ],
        ],
        'ad-campaigns' => [
            'title' => 'Ad Campaigns',
            'intro' => 'Review, approve and manage vendors\' paid advertising campaigns.',
            'steps' => [
                'Open the "Pending Review" tab to see campaigns waiting for a decision.',
                'Click a campaign to check its listings, budget, dates and creative.',
                'Click "Approve" or "Reject"; use "Pause" and "Resume" for live campaigns.',
                'Check "Fraud Alerts" for suspicious click patterns and use "Block IP" if needed.',
            ],
            'tips' => [
                'A campaign does not run until it is approved.',
            ],
        ],
        'ad-slots' => [
            'title' => 'Nawy Ads',
            'intro' => 'Define the paid ad slots vendors and marketers can book on the storefront.',
            'steps' => [
                'Click "+ New Slot".',
                'Fill in "Slot Name", "Slot Code", "Placement", "Country" and "Pricing Model".',
                'Set "Base Rate" and the "Min Booking Days" / "Max Booking Days".',
                'Tick "Available for booking" (and "Requires admin approval" if needed), then "Create Slot".',
            ],
            'tips' => [
                '"Slot Code" cannot be changed after creation.',
                'Choose "Listing Promotion" as the target type for the Nawy Ads boost.',
            ],
        ],
        'admin-listings' => [
            'title' => 'Platform Listings',
            'intro' => 'Products sold by Nawy itself (Nawy Options), always fulfilled from Nawy\'s FBN warehouses.',
            'steps' => [
                'Search by name or model number, and filter by "Country" or "Status".',
                'Click "New Listing" to sell a catalog product as Nawy.',
                'Click "Edit" to change price, status or "Daily Deal".',
                'Open a listing to see its stock per warehouse, flash sales and reviews.',
            ],
            'tips' => [
                'Stock sits in Nawy\'s FBN warehouses; change it from the listing page with "Adjust Stock".',
            ],
        ],
        'admin-listings.create' => [
            'title' => 'New platform listing',
            'intro' => 'Sell a catalog product variant directly as Nawy in one country.',
            'steps' => [
                'Pick the "Product Variant" and "Country" (both cannot be changed later).',
                'Enter "Price" and, optionally, a higher "Compare-at Price".',
                'Choose the FBN "Warehouse" and "Primary Shipping Method".',
                'Set "Preparation days (made to order)" if the item is made after ordering.',
                'Fill in weight and dimensions, then click "Create Listing".',
            ],
            'tips' => [
                'Fields marked * are required and are highlighted if missing.',
            ],
        ],
        'admin-listings.edit' => [
            'title' => 'Edit platform listing',
            'intro' => 'Change the price, fulfillment and visibility of a Nawy listing.',
            'steps' => [
                'Update "Price", "Compare-at Price" or "Status".',
                'Adjust "Preparation days (made to order)", "Max Order Quantity" or "Low Stock Threshold".',
                'Turn "Daily Deal" on and set "Daily Deal Ends At" if needed.',
                'Click "Save Changes".',
            ],
            'tips' => [
                'Stock is changed from the listing page ("Adjust Stock"), not from this form.',
            ],
        ],
        'admins' => [
            'title' => 'Admins',
            'intro' => 'Manage administrator accounts and what each one can access.',
            'steps' => [
                'Click "Add Administrator".',
                'Enter "Full Name", "Email", "Country" and "Status".',
                'Select at least one role under "Roles" and review "Effective Permissions".',
                'Click "Create Administrator"; login details are sent to the new admin by email.',
            ],
            'tips' => [
                'Use "Sessions" to see logins and "Deactivate" to block access without deleting.',
                '"Vendor Scope Restriction" limits an admin to their assigned vendors.',
            ],
        ],
        'adsupport' => [
            'title' => 'Knowledge Hub',
            'intro' => 'Write the help articles and collections shown in the Knowledge Hub.',
            'steps' => [
                'In "Knowledge Hub Collections", click "New Collection" to build the topic tree.',
                'In "Knowledge Hub Articles", click "New Article".',
                'Enter "Article Title", "Excerpt" and "Body", then choose a "Collection".',
                'Click "Save Draft" to keep working, or "Publish Now" to make it live.',
            ],
            'tips' => [
                'Tick "Feature on Knowledge Hub home page" to highlight an article.',
            ],
        ],
        'ai' => [
            'title' => 'AI Dashboard',
            'intro' => 'Monitor AI feature usage and give AI credits to vendors and marketers.',
            'steps' => [
                'Check "Credit Pool Summary" for credits used and remaining per feature.',
                'Under "Allocate Credits", choose "Vendor" or "Marketer" and enter the "Owner UUID".',
                'Pick the feature, enter the amount and an optional reset date, then click "Add Credits".',
                'Review "Recent Failures" to spot AI jobs that did not complete.',
            ],
            'tips' => [],
        ],
        'analytics' => [
            'title' => 'Analytics',
            'intro' => 'Platform-wide sales, customer and operations performance.',
            'steps' => [
                'Choose a country and a period ("Today", a preset, or "Custom").',
                'Click "Apply".',
                'Read the KPI cards: GMV, "Total Orders", "Avg. Order Value", "Return Rate".',
                'Switch tabs for ads, customers, flash sales, SLA, support and search reports.',
            ],
            'tips' => [
                'Each figure is compared with the previous period of the same length.',
            ],
        ],
        'app-contexts' => [
            'title' => 'App Contexts',
            'intro' => 'Configure the app sections (contexts), their home page per country and their bottom navigation.',
            'steps' => [
                'Open a context from the list.',
                'Edit "Name (English)", "Name (Arabic)", "Icon", "Color" and "Sort Order" under "General Settings".',
                'Under "Country Assignment & Home Pages", pick a "Home Page" per country and click "Save".',
                'Edit the "Default Bottom Navigation", or click "Add Country Override" for one country.',
            ],
            'tips' => [],
        ],
        'attributes' => [
            'title' => 'Attributes',
            'intro' => 'Define product attributes such as color, size or storage, used for filters and variants.',
            'steps' => [
                'Click "New Attribute".',
                'Enter "Name (English)", "Name (Arabic)" and a "Code".',
                'Choose the "Type" (e.g. "Select (single)", "Color") and an optional unit.',
                'In the "Values" tab, click "Add Value" for each option, then save.',
                'Link the attribute to categories from the category\'s "Attributes" tab.',
            ],
            'tips' => [
                '"Code" and "Type" cannot be changed after creation.',
            ],
        ],
        'banners' => [
            'title' => 'Banners',
            'intro' => 'Create and schedule promotional banners across the storefront and app.',
            'steps' => [
                'Click "+ New Banner" and enter an "Internal Name" and "Placement".',
                'Upload the "Desktop Image" and "Mobile Image".',
                'Set the "Link Type" and target (product, category, brand, flash sale or URL).',
                'Choose "Country", "Device Target", "Audience", "Priority" and the schedule.',
                'Click "Create Banner".',
            ],
            'tips' => [
                'Times are in Oman time; the end date must be after the start date.',
            ],
        ],
        'bestsellers' => [
            'title' => 'Bestseller Rankings',
            'intro' => 'See which products sell most per category and country.',
            'steps' => [
                'Filter by category and country.',
                'Read the "Rank" and "Total Sold" columns.',
                'Check "Ranked At" to see when the ranking was last calculated.',
            ],
            'tips' => [
                'Rankings are calculated automatically; they cannot be edited by hand.',
            ],
        ],
        'blog' => [
            'title' => 'Blog',
            'intro' => 'Write and publish blog posts and organise them into categories.',
            'steps' => [
                'Create categories first under "Blog Categories" with "New Category".',
                'In "Blog", click "New Post".',
                'Enter the title, excerpt and body in English and Arabic.',
                'Choose "Category", "Country" and a "Featured Image".',
                'Click "Save Draft", "Publish Now", or set a date with "Set Schedule".',
            ],
            'tips' => [],
        ],
        'brand-requests' => [
            'title' => 'Brand Requests',
            'intro' => 'Review brands that vendors asked to add to the catalog.',
            'steps' => [
                'Filter by status or search by brand name.',
                'Check the brand name, vendor and "Website".',
                'Click "Approve" to create the brand, or "Reject" and write a "Rejection reason".',
            ],
            'tips' => [
                'The vendor is notified of the decision and can use an approved brand right away.',
            ],
        ],
        'brands' => [
            'title' => 'Brands',
            'intro' => 'Manage the brands products can be linked to.',
            'steps' => [
                'Search brands, or filter by "Verified" and "Restricted".',
                'Click "Add Brand".',
                'Enter "Name (English)", "Name (Arabic)", "Website" and upload the "Brand Logo".',
                'Set "Active", "Verified" and "Restricted" under "Settings", then click "Create Brand".',
            ],
            'tips' => [
                '"Restricted" brands require sellers to have brand authorization.',
                'Vendor requests for new brands arrive in "Brand Requests".',
            ],
        ],
        'campaign-proposals' => [
            'title' => 'Vendor campaign proposals',
            'intro' => 'Review campaign ideas that vendors propose to Nawy.',
            'steps' => [
                'Filter by "Status".',
                'Click "View" on a proposal to read its details, dates and fee.',
                'Take a decision on the proposal page.',
            ],
            'tips' => [],
        ],
        'campaign-proposals.show' => [
            'title' => 'Campaign proposal',
            'intro' => 'Decide on one vendor campaign proposal.',
            'steps' => [
                'Read the proposal and click "Start review".',
                'Write a reply in "Reply to the vendor".',
                'Click "Request changes", "Reject", or "Accept & create draft campaign".',
                'If accepted, open the draft campaign linked on this page to finish it.',
            ],
            'tips' => [
                'A reply is required when you request changes or reject.',
            ],
        ],
        'carrier-claims' => [
            'title' => 'Carrier Claims',
            'intro' => 'Handle claims for lost, damaged, delayed or wrong shipments against carriers.',
            'steps' => [
                'Filter by status, carrier or type.',
                'Click "View" to read the description and evidence.',
                'Click "Mark Under Review" while you investigate.',
                'Under "Resolve Claim", choose "Approve" or "Reject", enter a "Compensation Amount" if any, and save.',
            ],
            'tips' => [
                'Leave the compensation blank when rejecting.',
            ],
        ],
        'carrier-scorecard' => [
            'title' => 'Carrier Scorecard',
            'intro' => 'Compare the performance of all active shipping companies.',
            'steps' => [
                'Choose a period: "This Week", "This Month", "This Quarter" or "This Year".',
                'Compare "Avg Rating", "On-Time %", "Claims" and "Approved %".',
                'Click "Details" to see a carrier\'s trend over time.',
            ],
            'tips' => [],
        ],
        'cart-card-offers' => [
            'title' => 'Cart Card Offers',
            'intro' => 'Show bank card cashback offers to customers in the cart.',
            'steps' => [
                'Click "New Card Offer" and choose the "Country".',
                'Enter the card and bank names and upload the "Card Image".',
                'Choose "Cashback Type", the amount, "Minimum Order Amount" and optional "Cashback Cap".',
                'Fill in the label template and "Apply URL", set validity dates, then click "Create Offer".',
            ],
            'tips' => [
                'Use {amount} and {card_name} in the label template.',
            ],
        ],
        'cart-upsell' => [
            'title' => 'Cart upsell (Nawy Options)',
            'intro' => 'Choose the Nawy products suggested in the cart, per country.',
            'steps' => [
                'Pick the country tab and tick "Show the strip in this country".',
                'Edit the titles and "Max products in the strip", then click "Save settings".',
                'Use "Add a product" to search Nawy listings by name or SKU.',
                'Set dates and badge per product, reorder with "Move up" / "Move down", and click "Save".',
            ],
            'tips' => [
                'Inactive, deleted or out-of-stock listings are not shown.',
            ],
        ],
        'categories' => [
            'title' => 'Categories',
            'intro' => 'Manage the product category tree, commissions and shipping defaults.',
            'steps' => [
                'Search categories or filter by "Scope".',
                'Click "New Category" to add one, or open a category to edit it.',
                'Toggle "Featured" directly from the list.',
                'Use "Merge category" to move everything from one category into another.',
            ],
            'tips' => [
                'Merging cannot be undone; review "Check before merging" first.',
            ],
        ],
        'categories.create' => [
            'title' => 'New category',
            'intro' => 'Add a category and set how products in it are sold.',
            'steps' => [
                'In "General", enter the English and Arabic names and choose the "Parent Category".',
                'Set "Active", "Is Visible" and where it appears in "Status & visibility".',
                'Choose "Countries", required "Attributes" and "Shipping methods".',
                'Set the vendor commission in "Commissions".',
                'Click "Create category".',
            ],
            'tips' => [
                'Fields marked * are required; sections with errors show a counter and the fields are highlighted.',
            ],
        ],
        'categories.edit' => [
            'title' => 'Edit category',
            'intro' => 'Change a category\'s details, availability, attributes, shipping and commissions.',
            'steps' => [
                'Switch between the tabs: "General", "Countries", "Attributes", "Shipping methods", "Commissions", "SEO".',
                'Make your changes; "You have unsaved changes" reminds you to save.',
                'Tick "Also apply to all sub-categories" to copy availability down the tree.',
                'Click "Save all".',
            ],
            'tips' => [
                'If saving fails, fix the highlighted fields; nothing is saved until all are valid.',
            ],
        ],
        'cities' => [
            'title' => 'Cities',
            'intro' => 'Manage delivery cities and link each one to a shipping zone.',
            'steps' => [
                'Click "Add City", or "Bulk Import CSV" to add many at once.',
                'Enter the English and Arabic names and select the country.',
                'Choose the "Zone Name" and tick "Cash on Delivery Available" if allowed.',
                'Click "Save City".',
            ],
            'tips' => [
                'A city with no zone (marked ⚠) cannot receive deliveries.',
            ],
        ],
        'classifieds' => [
            'title' => 'Classifieds',
            'intro' => 'Manage classified categories and review classified listings.',
            'steps' => [
                'In "Categories", click "New Category" and set names, image and countries.',
                'Open a category\'s commission page to set marketer amounts and platform fees, then "Save".',
                'In "Listings", filter by status and click "View".',
                'Check details, images and attachments, then click "Approve" or "Reject".',
            ],
            'tips' => [
                'Pending listings stay hidden from customers until approved.',
            ],
        ],
        'contracts' => [
            'title' => 'Contracts',
            'intro' => 'Manage contract templates and see who signed them.',
            'steps' => [
                'In "Contract Templates", click "New template".',
                'Choose the "Scope", "Country" and how the contract is provided (editor or file).',
                'Set "Acceptance" and a "Summary of changes", then click "Save".',
                'Use "Contract Signatures" and "Customer Contracts" to find signed copies.',
            ],
            'tips' => [
                'The top of "Contract Templates" lists countries and sections that still have no contract.',
            ],
        ],
        'contracts.templates.create' => [
            'title' => 'New contract template',
            'intro' => 'Write a contract vendors, marketers or customers must accept.',
            'steps' => [
                'Enter "Name" and choose the "Scope" (e.g. "Seller Agreement (platform)").',
                'Pick the "Country" and tick "Default for the country" if it applies to all.',
                'Choose "Write in editor" and fill both languages, or "Upload file".',
                'Set "Acceptance" and "Notice period (days)", then click "Save".',
            ],
            'tips' => [
                'Arabic is the official language of the contract document.',
            ],
        ],
        'countries' => [
            'title' => 'Countries',
            'intro' => 'Launch countries and set their currency, tax, payments and shipping.',
            'steps' => [
                'Click "Add Country", or "Configure" on an existing one.',
                'Fill in the "General", "Payment Gateways" and "Shipping" tabs and save each.',
                'Click "Launch" when it is ready; the button lists anything still missing.',
                'Use "Deactivate" to hide a live country temporarily.',
            ],
            'tips' => [
                '"Open to sellers" controls whether vendors can sell in that country.',
            ],
        ],
        'coupon-participation-invitations' => [
            'title' => 'Coupon Participation Invitations',
            'intro' => 'Invite vendors to join a coupon campaign for a participation fee.',
            'steps' => [
                'Click "New Invitation".',
                'Enter "Title" and "Description", and choose the coupon in "Select a coupon".',
                'Set "Maximum participants", "Minimum participation fee" and "Registration deadline".',
                'Click "Create Invitation", then open it with "View" to approve vendor requests.',
            ],
            'tips' => [],
        ],
        'coupons' => [
            'title' => 'Coupons',
            'intro' => 'Create discount codes and track how they are used.',
            'steps' => [
                'Filter by type, scope or status.',
                'Click "New Coupon" to create a code.',
                'Click "View" to see usage and the usage chart.',
                'Click "Edit" to change dates, limits or deactivate a coupon.',
            ],
            'tips' => [
                'Vendor-owned coupons are created by vendors and labelled "Vendor-owned".',
            ],
        ],
        'coupons.create' => [
            'title' => 'New coupon',
            'intro' => 'Set up a discount code and who can use it.',
            'steps' => [
                'Enter a "Code" (or click "Generate") and an "Internal Name".',
                'Choose the discount "Type" and "Value", and the "Applies To" scope.',
                'Set "Usage Limits", "Minimum Order Amount" and "Customer Eligibility".',
                'Choose "Funded By", "Countries" and the "Validity Period".',
                'Click "Create Coupon".',
            ],
            'tips' => [
                'Leave targeting fields blank to apply to all vendors, marketers or countries.',
                'Fields marked * are required and highlighted if missing.',
            ],
        ],
        'coupons.edit' => [
            'title' => 'Edit coupon',
            'intro' => 'Change a coupon\'s limits, targeting or validity.',
            'steps' => [
                'Update the discount, "Usage Limits" or "Validity Period".',
                'Add or remove targeted vendors, marketers or products.',
                'Untick "Active" to stop the coupon immediately.',
                'Click "Save Changes".',
            ],
            'tips' => [
                'The header shows how many times the coupon has already been used.',
            ],
        ],
        'currencies' => [
            'title' => 'Currencies',
            'intro' => 'Manage currencies and their exchange rates to the base currency.',
            'steps' => [
                'Search a currency and click "Edit".',
                'Set the symbol, "Decimal Places" and "Active".',
                'To fix a rate, tick "Manually Override Rate (skip auto sync)" and enter it.',
                'Click "Save", or "Sync Exchange Rates" to refresh all automatic rates.',
            ],
            'tips' => [
                'Manual rates are not changed by the automatic sync.',
            ],
        ],
        'currency-exchange-rates' => [
            'title' => 'Currency Exchange Rates',
            'intro' => 'A history of exchange rate snapshots used for conversions.',
            'steps' => [
                'Click "Add Exchange Rate Snapshot".',
                'Choose "From Currency" and "To Currency".',
                'Enter "Rate Numerator", "Rate Denominator" and "Effective At", then save.',
            ],
            'tips' => [
                'A snapshot applies from its effective date onward.',
            ],
        ],
        'custom-pages' => [
            'title' => 'Custom Pages',
            'intro' => 'Build storefront landing pages that group products from chosen categories.',
            'steps' => [
                'Click "New Custom Page".',
                'Enter the names, "Slug", description and image.',
                'Choose "Listing types" and add categories in "Categories".',
                'Set "Is Active" and "Show Filters Sidebar", then click "Save Changes".',
            ],
            'tips' => [],
        ],
        'customers' => [
            'title' => 'Customers',
            'intro' => 'Find customer accounts and see their full history.',
            'steps' => [
                'Search by name, email or phone, and filter by status, country or dates.',
                'Open a customer to see orders, addresses, returns, disputes and tickets.',
                'Check "Wallet & Credits" and loyalty on the customer page.',
                'Use export to download the filtered list.',
            ],
            'tips' => [
                '"Suspended" and "Banned" customers cannot place orders.',
            ],
        ],
        'dashboard' => [
            'title' => 'Dashboard',
            'intro' => 'A daily overview of sales, orders and items that need attention.',
            'steps' => [
                'Choose a country and period ("Today", "This Week", "This Month").',
                'Check GMV, "Total Orders", "Commission Revenue" and "Active Sellers".',
                'Review pending items and low-stock alerts.',
                'Click "View All Orders" to work through recent orders.',
            ],
            'tips' => [],
        ],
        'delivery' => [
            'title' => 'Delivery',
            'intro' => 'Manage Nawy\'s own delivery fleet: agents, zones, assignments and payments.',
            'steps' => [
                'Add agents in "Delivery Agents" and zones in "Delivery Zones".',
                'Assign shipments in "Delivery Assignments".',
                'Settle collected cash in "COD Settlements".',
                'Pay agents in "Delivery Payouts".',
            ],
            'tips' => [],
        ],
        'delivery.agents.index' => [
            'title' => 'Delivery Agents',
            'intro' => 'Manage delivery agents and their performance.',
            'steps' => [
                'Click "Add Agent" and fill in the agent\'s details and zone.',
                'Filter by country, zone, status or type ("Platform" / "Third Party").',
                'Open an agent to see deliveries and earnings.',
            ],
            'tips' => [
                'Suspended agents receive no new assignments.',
            ],
        ],
        'delivery.assignments.index' => [
            'title' => 'Delivery Assignments',
            'intro' => 'Assign shipments to agents and follow them live.',
            'steps' => [
                'Click "Auto Assign", or "Manual Assign" to pick the agent yourself.',
                'Filter by status, agent, zone or dates.',
                'Open "Live Map" to see where agents are now.',
                'Click "↻ Refresh" to update the list.',
            ],
            'tips' => [],
        ],
        'delivery.cod-settlements.index' => [
            'title' => 'COD Settlements',
            'intro' => 'Collect cash-on-delivery money that agents are holding.',
            'steps' => [
                'Check "Cash in Agents\' Custody" for each agent.',
                'Click "Generate Settlement", choose the agent and period, then "Generate".',
                'Open "View History" to confirm or dispute a settlement.',
            ],
            'tips' => [],
        ],
        'delivery.payouts.index' => [
            'title' => 'Delivery Payouts',
            'intro' => 'Generate and pay agent earnings per period.',
            'steps' => [
                'Click "+ Generate Payouts", set "Period Start" and "Period End", then "Generate".',
                'Review gross, deductions and net, then click "Approve".',
                'Click "Process", choose the "Payment Method" and "Payment Reference", then "Mark as Paid".',
            ],
            'tips' => [],
        ],
        'delivery.zones.index' => [
            'title' => 'Delivery Zones',
            'intro' => 'Define geographic zones, their fees and the agents who serve them.',
            'steps' => [
                'Click "+ Add Zone" and choose the country.',
                'Enter "Zone Name", "Code", "Delivery Fee", "COD Fee" and "Max Agents".',
                'Open the zone with "View" to add cities and agents.',
            ],
            'tips' => [
                'For distance-based fees, click "Open distance pricing".',
            ],
        ],
        'disputes' => [
            'title' => 'Disputes',
            'intro' => 'Handle cases where a customer and a vendor disagree about an order.',
            'steps' => [
                'Filter by status, reason or "Assigned to"; start with "Open" and "Escalate".',
                'Open a dispute and click "Assign to me".',
                'Talk to both parties, then record the outcome.',
            ],
            'tips' => [
                'Watch the "Unassigned" count so no case is left waiting.',
            ],
        ],
        'disputes.show' => [
            'title' => 'Dispute case',
            'intro' => 'Talk to both parties and record the final decision.',
            'steps' => [
                'Read the order, reason and messages, and click "Assign to me".',
                'Write to both parties and click "Send Reply"; tick "Internal note" for admin-only notes.',
                'Under "Resolve Dispute", choose the "Outcome" and any compensation.',
                'Add "Resolution Notes" and save.',
            ],
            'tips' => [
                'A resolved or closed dispute must be reopened via its status before you can reply.',
            ],
        ],
        'docs' => [
            'title' => 'Documentation',
            'intro' => 'Read how each panel and platform feature works.',
            'steps' => [
                'Choose a panel guide (admin, partner, delivery, carrier, travel) from the menu.',
                'Or open a feature guide such as "Order Lifecycle", "Warehouses & FBN" or "Flash Sales".',
                'Follow the links inside a guide to the related admin pages.',
            ],
            'tips' => [],
        ],
        'faqs' => [
            'title' => 'FAQs',
            'intro' => 'Manage the frequently asked questions shown to customers.',
            'steps' => [
                'Choose the "Context" where the questions appear.',
                'Click "New FAQ".',
                'Enter the question and answer in English and Arabic and a "Sort order".',
                'Click "Save"; use "Toggle active" to hide a question.',
            ],
            'tips' => [],
        ],
        'fbn' => [
            'title' => 'Fulfilled by Nawy (FBN)',
            'intro' => 'Manage vendor stock held in Nawy warehouses: inbound shipments, fees and price rules.',
            'steps' => [
                'Open "FBN Inbound" to approve and receive vendor shipments.',
                'Open "FBN Storage Fees" to generate and review monthly storage charges.',
                'Open "FBN Inbound Processing Fees" to set receiving fees.',
                'Open "FBN Minimum Prices" to set the lowest allowed prices.',
            ],
            'tips' => [
                'Nawy alone manages FBN stock: vendors send inbound shipments or request a withdrawal.',
            ],
        ],
        'fbn.inbound' => [
            'title' => 'FBN Inbound',
            'intro' => 'Track every vendor shipment sent to a Nawy warehouse, from request to receipt.',
            'steps' => [
                'Filter by "Status" or "Warehouse", or search.',
                'Click "Approve" (optionally add "Expected Arrival") or "Reject" with a reason.',
                'Use "Update Tracking", then "Save & Mark Shipped" when the vendor ships.',
                'On arrival, click "Mark as Received", enter "Quantity Received" and "Confirm Receipt".',
            ],
            'tips' => [
                'Only the received quantity is added to FBN stock.',
            ],
        ],
        'fbn.inbound-fees' => [
            'title' => 'FBN Inbound Processing Fees',
            'intro' => 'Fees charged on received FBN shipments, and how they are calculated per country.',
            'steps' => [
                'Filter by "Status" and "Country", or search.',
                'Click "Inbound processing fee settings" to set the "Fee basis" and "Amount".',
                'Optionally set a "Monthly free window" or "Free period", then "Save".',
                'To cancel a fee, click "Reverse", add a reason and "Confirm reversal".',
            ],
            'tips' => [
                'If already deducted on a payout, the vendor is credited on the next one.',
            ],
        ],
        'fbn.marketplace' => [
            'title' => 'FBN Marketplace',
            'intro' => 'Set special shipping requirements and commission overrides for single marketplace listings.',
            'steps' => [
                'Click "+ New Rule" and paste the "Vendor Listing ID".',
                'Choose "Commission Type" and enter "Commission Value" and any "Extra Delivery Fee".',
                'Set "Max Weight (kg)", "Max Dimensions", and tick "Requires Special Vehicle" or "Requires Refrigeration" if needed.',
                'Click "Save Rule".',
            ],
            'tips' => [],
        ],
        'fbn.minimum-prices' => [
            'title' => 'FBN Minimum Prices',
            'intro' => 'Set the lowest price an FBN listing may be sold at, per country or category.',
            'steps' => [
                'Choose a "Country" and click "Filter".',
                'Click "Add rule", pick a "Category" (empty = country default), enter "Minimum price" and "Policy".',
                'Tick "Active" and click "Save".',
                'Open "Live listings below the minimum" to see listings under it.',
            ],
            'tips' => [
                'Listings already below a new minimum stay live and appear in the report.',
            ],
        ],
        'fbn.storage-fees' => [
            'title' => 'FBN Storage Fees',
            'intro' => 'Monthly warehouse storage charges per vendor, based on chargeable weight and days in storage.',
            'steps' => [
                'Filter by month or search by vendor or product.',
                'Click "Generate Monthly Fees", pick the month and "Queue Job".',
                'Open "Storage Fee Free Period Rules" to set free days by weight range.',
                'After changing rules, click "Recalculate pending fees" to apply them.',
            ],
            'tips' => [
                'Only pending fees are recalculated.',
            ],
        ],
        'fbt' => [
            'title' => 'Product Relations',
            'intro' => 'Link products that are frequently bought together so they are suggested to customers.',
            'steps' => [
                'Search by product name or SKU, or filter by "Has Relations".',
                'Click "Manage" on a product.',
                'Add or remove its related products and save.',
            ],
            'tips' => [],
        ],
        'flash-sales' => [
            'title' => 'Flash Sales',
            'intro' => 'Plan time-limited sales, collect vendor submissions and monitor them while live.',
            'steps' => [
                'Click "New Flash Sale" and fill in the details and timeline.',
                'Open the sale and use "Open Submissions" so vendors can submit products.',
                'Invite vendors with "Auto-Invite Eligible" or "Invite Manually".',
                'Review submissions, then "Close Submissions" and approve the sale to go live.',
            ],
            'tips' => [
                'Flash prices are what customers are charged during the sale period.',
            ],
        ],
        'flash-sales.create' => [
            'title' => 'New Flash Sale',
            'intro' => 'Create a flash sale with its timeline, discount rules and vendor eligibility.',
            'steps' => [
                'On "Details", enter "Name (English)", "Name (Arabic)" and the "Timeline" dates.',
                'On "Rules & Eligibility", set "Minimum discount %" and "Max products per vendor".',
                'Set "Eligible tiers", "Minimum seller rating" and "Eligible Categories".',
                'Set "Maximum approved slots" and any "Commission override %", then click "Save".',
            ],
            'tips' => [
                'Required fields are marked * and highlighted if left empty.',
            ],
        ],
        'flash-sales.show' => [
            'title' => 'Flash Sale Details',
            'intro' => 'Run one flash sale: invitations, submission review, live monitoring and analytics.',
            'steps' => [
                'On "Invitations", invite vendors or use "Invite Marketers".',
                'On "Submissions", review each product and click "Save Decision", or use "Bulk Reject".',
                'Use "Add Products" to add a vendor\'s listing yourself.',
                'Follow sales in "Live Monitor" and results in "Analytics".',
            ],
            'tips' => [
                'A "Possible fake discount" warning must be acknowledged before approving that product.',
            ],
        ],
        'footer-settings' => [
            'title' => 'Footer Settings',
            'intro' => 'Manage the links shown in the storefront footer.',
            'steps' => [
                'Pick a tab: "Social Links", "Bottom Links", "App Store Links" or "Payment Methods".',
                'Click "Add Link" and enter "Label (English)", "Label (Arabic)" and "URL".',
                'Set "Sort order" and "Active", then click "Save".',
            ],
            'tips' => [
                'Deleting a link cannot be undone; set it inactive to hide it instead.',
            ],
        ],
        'gift-cards' => [
            'title' => 'Gift Cards',
            'intro' => 'Create gift card batches and track individual cards and redemptions.',
            'steps' => [
                'Open "Gift Card Batches" and click "Create Batch".',
                'Open a batch to "Activate Batch", "Download PIN Codes" or "Export CSV".',
                'Search cards by code and click "View card" for its history.',
            ],
            'tips' => [],
        ],
        'gift-cards.batches.create' => [
            'title' => 'New Gift Card Batch',
            'intro' => 'Generate many gift cards of the same value in one go.',
            'steps' => [
                'Enter "Name", "Currency", "Amount" and "Quantity" (up to 10,000).',
                'Set the "Expiry Date" and "Activate Immediately?".',
                'To sell them in the store, tick "Available for Purchase?" and add titles and image.',
                'Set "Min Quantity per Order" and "Max Quantity per Order", then click "Create Batch".',
            ],
            'tips' => [
                'Required fields are marked * and highlighted if left empty.',
            ],
        ],
        'helpcenter' => [
            'title' => 'Help Center',
            'intro' => 'Write the articles and categories of the Seller Help Center.',
            'steps' => [
                'Open "Help Center Categories" and click "New Category" to build the category tree.',
                'Open "Help Center Articles" and create a new article.',
                'Enter the "Article Title", "Excerpt" and "Body" in both languages.',
                'Choose a "Category" and "Country", then click "Save Draft" or "Publish Now".',
            ],
            'tips' => [
                'Tick "Feature on Help Center home page" to feature an article.',
            ],
        ],
        'hubs' => [
            'title' => 'Hub',
            'intro' => 'A shortcut page that groups related admin screens (finance, people or reports) in one place.',
            'steps' => [
                'Read the short description under each link.',
                'Click a card to open that screen with its own filters and exports.',
            ],
            'tips' => [],
        ],
        'international-shipping-rates' => [
            'title' => 'International Shipping Rates',
            'intro' => 'Set the cost and delivery time for shipping between two countries.',
            'steps' => [
                'Click "Add Rate".',
                'Choose "Origin Country", "Destination Country" and a "Carrier" (or generic).',
                'Enter "Base Fee", "Rate per kg", "Customs Fee" and the ETA days.',
                'Tick "Active" and click "Save".',
            ],
            'tips' => [
                'Vendors only receive orders from the countries they ship to (their ship-to countries).',
            ],
        ],
        'ledger' => [
            'title' => 'Ledger',
            'intro' => 'A read-only record of every money movement on the platform, for audits and reconciliation.',
            'steps' => [
                'Filter by "Account Type", "Currency", dates or "Reference Type".',
                'Check that "Balance Check" shows "Balanced".',
                'Click a "Group ID" to see all entries of one transaction.',
            ],
            'tips' => [
                'Entries are append-only: mistakes are fixed by new entries, never by editing.',
            ],
        ],
        'live-streams' => [
            'title' => 'Live Streams',
            'intro' => 'Schedule and broadcast live video or radio streams to customers.',
            'steps' => [
                'Click "New Stream" and choose "Live broadcast" or "Radio channel".',
                'Enter "Title (English)", "Title (Arabic)" and "Scheduled At", then save.',
                'Open the stream, check camera and microphone with "Start preview".',
                'Click "Go Live Now", and "End Stream" when done.',
            ],
            'tips' => [
                'For a radio channel, upload the audio or video file and pick a "Playback mode".',
            ],
        ],
        'loyalty' => [
            'title' => 'Loyalty program',
            'intro' => 'Configure how customers earn and redeem loyalty points in each country.',
            'steps' => [
                'Choose the "Country".',
                'Set "Earning & redemption" rules and tick "Program active in this country".',
                'Set "Timing & bonuses" (pending days, referral and welcome bonuses) and click "Save".',
                'Edit "Tiers" with "Add tier" and manage "Bonus rules".',
            ],
            'tips' => [],
        ],
        'marketer-ad-packages' => [
            'title' => 'Ad Packages',
            'intro' => 'Create the ad packages marketers can subscribe to, and review their payments.',
            'steps' => [
                'Click "New package" and enter name, price, "Target", duration and "Features (one per line)".',
                'Tick "Active" and click "Save".',
                'Under "Pending subscriptions", open the "Payment proof".',
                'Click "Approve" or "Reject".',
            ],
            'tips' => [],
        ],
        'marketer-campaigns' => [
            'title' => 'Marketer Campaigns',
            'intro' => 'Review and approve campaigns that pay marketers and influencers a commission to promote products.',
            'steps' => [
                'Filter by "Status", "Country" or "Source" (e.g. "Offers market").',
                'Click "View" on a campaign that is "Pending Review".',
                'Check terms and marketers, then "Approve Campaign" or "Approve & Send Invitations".',
                'Track money in "Marketer Campaigns Revenue".',
            ],
            'tips' => [],
        ],
        'marketer-campaigns.create' => [
            'title' => 'New Campaign',
            'intro' => 'Launch a marketer campaign on behalf of a vendor.',
            'steps' => [
                'Choose the "Vendor", "Country" and "Vendor Listing".',
                'Select marketers to invite, or tick "Open to all registered affiliates & brokers".',
                'Set "Max Commission Budget" and the campaign end date.',
                'Add "Campaign Title" and "Internal Notes", then click "Create Campaign".',
            ],
            'tips' => [
                'An unlimited budget requires an end date.',
            ],
        ],
        'marketer-challenges' => [
            'title' => 'Marketer challenges',
            'intro' => 'Run time-limited challenges with tiered rewards for marketers, and feature top marketers.',
            'steps' => [
                'Click "New challenge" and set "Country", names, "Starts" and "Ends".',
                'Choose "Eligible marketers" and "Sections", then add reward tiers with "Add tier".',
                'Click "Save as draft" and publish when ready.',
                'Under "Featured marketers on the homepage", search a marketer and click "Feature".',
            ],
            'tips' => [],
        ],
        'marketer-jobs' => [
            'title' => 'Marketer Jobs',
            'intro' => 'Manage marketer job types (influencer, affiliate, broker…) and which categories each can promote.',
            'steps' => [
                'Click "Add Job" and enter "Key (key)", Arabic and English names and "Sort Order".',
                'Click "Edit" on a job to choose "Categories Available for this Job".',
                'Use "Activate" or "Deactivate" to show or hide a job.',
            ],
            'tips' => [],
        ],
        'marketer-listings' => [
            'title' => 'Marketer Listings',
            'intro' => 'Review products that marketers list for sale before they go live.',
            'steps' => [
                'Search by product or marketer and filter by status.',
                'Click "View" on a listing awaiting review.',
                'Click "Approve", or enter a reason and click "Reject listing".',
            ],
            'tips' => [],
        ],
        'marketer-settings' => [
            'title' => 'Marketer Settings',
            'intro' => 'Set default influencer commissions, commission fees and campaign fees per country.',
            'steps' => [
                'Open the "Default influencer commission" tab, choose a "Country" and save.',
                'Add category exceptions under "Category overrides".',
                'On "Commission fees", set the percentage and fixed fee; check the "Example" column.',
                'On "Campaign fees", click "Edit fixed fees" or "Edit variable fees".',
            ],
            'tips' => [],
        ],
        'marketers' => [
            'title' => 'Marketers',
            'intro' => 'Approve, manage and support marketers, influencers and affiliates.',
            'steps' => [
                'Filter by "Type", "Status", "Country" or "Has contract".',
                'Open a pending marketer and click "Approve & Activate" or "Reject".',
                'On the profile, set ad prices, sample sizes and contracts.',
                'Use "Suspend Account" or "Reactivate" when needed.',
            ],
            'tips' => [
                'Use "Add Marketer" to create an account on someone\'s behalf.',
            ],
        ],
        'marketing-fees' => [
            'title' => 'Marketing Fees',
            'intro' => 'Set the variable campaign fee per country and category, and export fee reports.',
            'steps' => [
                'Choose a "Country" and set the flat amount or percentage, then "Save".',
                'Under "Add / update rule", pick a "Category" and "Fulfillment type" and enter the percentage.',
                'Review "Existing rules" and delete any you no longer need.',
                'Set a period and click "Export CSV" for the report.',
            ],
            'tips' => [],
        ],
        'my-acquisition-commissions' => [
            'title' => 'My Acquisition Commissions',
            'intro' => 'See the commission you earn on sales of vendors you brought to the platform.',
            'steps' => [
                'Review each vendor\'s "Commission Rate" and sales this month.',
                'Check "Total Earned" and "Expires On" for each vendor.',
            ],
            'tips' => [],
        ],
        'newsletter' => [
            'title' => 'Newsletter',
            'intro' => 'View newsletter subscribers and export the list.',
            'steps' => [
                'Filter by "Active" or "Unsubscribed".',
                'Click "Export CSV" to download the list.',
            ],
            'tips' => [],
        ],
        'notification-management' => [
            'title' => 'Notification Management',
            'intro' => 'See every notification sent to customers and send new broadcasts.',
            'steps' => [
                'Filter the log by "Channel", "Type" or date.',
                'Click "Send Notification".',
                'Choose the "Target" (by country or specific customers) and "Channels".',
                'Enter titles and bodies in English and Arabic, then "Send Broadcast".',
            ],
            'tips' => [
                'Broadcasts are queued, so delivery can take a few minutes.',
            ],
        ],
        'notifications' => [
            'title' => 'Notifications',
            'intro' => 'Your own admin notifications.',
            'steps' => [
                'Click a notification to open the related page.',
                'Click "Mark all read" to clear the counter.',
            ],
            'tips' => [],
        ],
        'orders' => [
            'title' => 'Orders',
            'intro' => 'Find and follow every customer order across all vendors.',
            'steps' => [
                'Search by order number or filter by "Status", "Payment Status", "Country" or "Risk Score".',
                'Click "View" to open an order.',
                'Check sub-orders, shipping and payments on the order page.',
            ],
            'tips' => [
                'Orders with a high risk score should be checked before shipping.',
            ],
        ],
        'orders.show' => [
            'title' => 'Order details',
            'intro' => 'Everything about one order: items per seller, shipping, payments, disputes and risk.',
            'steps' => [
                'Review "Order Items" per seller, with their SLA ship deadline.',
                'Use "Assign Shipping" or "Reassign" to set the carrier for a sub-order.',
                'Check "Payment Transactions", "Status History" and "Risk Assessment".',
                'Use "Update Status", "Process Refund", "Force Cancel", "Escalate Dispute" or "Flag Fraud" as needed.',
            ],
            'tips' => [
                'Each seller ships its own sub-order; made-to-order items add preparation days.',
            ],
        ],
        'packaging' => [
            'title' => 'Packaging Supplies',
            'intro' => 'Manage the packaging items vendors can order and process their orders.',
            'steps' => [
                'In "Packaging Catalog", click "Add Item" and fill in names, type, size and image.',
                'Use "Add Country" to set price and stock per country, then "Save".',
                'Open "Packaging Orders" and open a request.',
                'Click "Approve" or "Reject Request", then "Mark as Shipped" and "Mark as Delivered".',
            ],
            'tips' => [],
        ],
        'page-builder' => [
            'title' => 'Page Builder',
            'intro' => 'Build storefront pages (home, category, brand, vendor, custom) from ready-made sections.',
            'steps' => [
                'Choose a page, or click "New page" and set its type and country.',
                'Click "Add section", pick a template and fill in its content.',
                'Drag sections to reorder, or hide them with the eye icon.',
                'Click "Preview", then "Publish".',
            ],
            'tips' => [
                'Changes are not visible to customers until you publish.',
                'Use "Version history" to restore a previous published version.',
            ],
        ],
        'paid-ad-bookings' => [
            'title' => 'Paid Ad Bookings',
            'intro' => 'Review and approve vendor bookings of paid ad slots.',
            'steps' => [
                'Filter by "Status" or "Payment", or search by reference or vendor.',
                'Open a booking and check its dates, rate and "Ad Creatives".',
                'For offline payments, check the proof and click "Mark as Paid".',
                'Click "Approve Booking" or "Reject Booking".',
            ],
            'tips' => [
                'Approving a booking makes it active.',
            ],
        ],
        'payment-gateways' => [
            'title' => 'Payment Gateways',
            'intro' => 'Choose which payment gateways customers can use in each country.',
            'steps' => [
                'Find the country and click "Add Gateway".',
                'Choose the "Gateway", display names and "Environment" ("Sandbox" or "Production").',
                'Set "Sort Order" and activate it.',
                'Use "Rules by product type & category" to limit gateways for some products.',
            ],
            'tips' => [
                'A gateway without credentials cannot take payments; use "Test" to check it.',
            ],
        ],
        'payouts' => [
            'title' => 'Payouts',
            'intro' => 'Review and pay vendor earnings after commissions, fees and refunds.',
            'steps' => [
                'Filter by "Status", "Currency" or vendor and click "View".',
                'Check the "Financial Breakdown" (commission, gateway, FBN and ad fees).',
                'Click "Recalculate" if figures changed, then "Approve".',
                'After paying, click "Mark as Completed", or "Put on Hold" with a reason.',
            ],
            'tips' => [],
        ],
        'platform-promo-links' => [
            'title' => 'Nawy promotion links',
            'intro' => 'Create tracked links and QR codes for a vendor store or product.',
            'steps' => [
                'Under "New promotion link", choose "Vendor store" or "Product listing".',
                'Pick the vendor or listing, enter "Label", "Channel" and dates.',
                'Click "Create link and QR".',
                'Open a link to "Copy link", "Download QR (PNG)" and see clicks and orders.',
            ],
            'tips' => [
                'Without a fee rule, links are tracked but no fee is charged.',
            ],
        ],
        'portal-analytics' => [
            'title' => 'Portal Analytics',
            'intro' => 'Track visits and the registration funnel of the seller and marketer portal.',
            'steps' => [
                'Choose dates, "Group by", "Country" and "Registration flow", then "Apply".',
                'Tick "Compare with previous period" to see the change.',
                'Check each step\'s "Drop-off" and "Validation errors" in the funnel.',
                'Use "Export" to download Excel, CSV or Word.',
            ],
            'tips' => [],
        ],
        'portal-content' => [
            'title' => 'Portal Content',
            'intro' => 'Edit texts, links and images on the public seller and marketer portal pages.',
            'steps' => [
                'Click "Edit by country" on a page.',
                'Choose the "Country" and open a section.',
                'Edit the English and Arabic text, URL or image.',
                'Click "Save Page".',
            ],
            'tips' => [
                'Leave a URL empty to use the default link.',
            ],
        ],
        'pos-reports' => [
            'title' => 'In-store reports',
            'intro' => 'Sales, refunds and cash sessions recorded in physical stores.',
            'steps' => [
                'Set "From" and "To" dates and click "Filter".',
                'Review totals, refunds and identified customers.',
                'Open a sale for its items and points.',
                'Compare "Expected cash" with "Counted cash" for each session.',
            ],
            'tips' => [],
        ],
        'product-highlights' => [
            'title' => 'Product Highlights',
            'intro' => 'Short feature points shown on a product page.',
            'steps' => [
                'Click "Add Highlight".',
                'Choose the "Product" and enter the "Name".',
                'Set "Sort Order" and click "Save".',
            ],
            'tips' => [],
        ],
        'product-link-commission' => [
            'title' => 'Product link / QR commission',
            'intro' => 'Lower the commission on sales that come through a vendor\'s own product link or QR code.',
            'steps' => [
                'Set the "Attribution window (days)".',
                'Tick "Rule active", choose "Sale models" and the "Discount type", then "Save".',
                'Under "Rules per section", add exceptions with "Save section rule".',
            ],
            'tips' => [
                'Without section rules, the country rule applies everywhere.',
            ],
        ],
        'product-requests' => [
            'title' => 'Product Requests',
            'intro' => 'Review requests from vendors and marketers to add products that are not yet in the catalog.',
            'steps' => [
                'Search by request number, product name or barcode, or filter by status.',
                'Click "View" to open a request.',
                'Approve it to create the product, or reject it with a reason.',
            ],
            'tips' => [
                'A brand that is "not in brand list" may need a brand request first.',
            ],
        ],
        'product-requests.show' => [
            'title' => 'Request details',
            'intro' => 'Check one product request and turn it into a catalog product.',
            'steps' => [
                'Check names, "Category", "Brand", "Barcode (GTIN)" and images.',
                'Read the "Notes for the review team" and the variants requested.',
                'Click "Approve & complete product details" to open a pre-filled product form.',
                'Or click "Reject request" and give a reason.',
            ],
            'tips' => [],
        ],
        'products' => [
            'title' => 'Products',
            'intro' => 'The master catalog: every product that vendors and Nawy can list and sell.',
            'steps' => [
                'Search by "Name / GTIN" or filter by category, brand and status.',
                'Click "Add Product" to create a new catalog product.',
                'Tick rows to "Publish", "Archive" or mark them "Featured" in bulk.',
                'Use "Edit" to change details, or "Hide" to remove it from the store.',
            ],
            'tips' => [
                'Use "Hide instead" of "Delete" when sellers already list the product.',
            ],
        ],
        'products.create' => [
            'title' => 'Add Product',
            'intro' => 'Create a catalog product that vendors can then attach their listings to.',
            'steps' => [
                'In "Basic Info", fill both names, "Category" and "Brand".',
                'Add descriptions and "Specifications" in "Content".',
                'For sizes or colours, enable "Has Variants" and click "Generate combinations".',
                'Upload "Images", set "Country Availability", then "Save".',
            ],
            'tips' => [
                'Fields marked * are required and highlighted if missing.',
                'For a reused barcode, "Continue anyway" only if the product differs.',
            ],
        ],
        'products.edit' => [
            'title' => 'Edit Product',
            'intro' => 'Update a product, its variants, countries, SEO and cost data.',
            'steps' => [
                'Use the tabs at the top to reach each section.',
                'Change the status in the "Classification" card (Draft, Active, Discontinued…).',
                'In "Variants", edit SKUs and weights or "Bulk upload images".',
                'Click "Save Changes"; use "Save Cost Data" separately in the "Product Cost" tab.',
            ],
            'tips' => [
                'A variant is only shoppable once a vendor or Nawy listing exists for it.',
            ],
        ],
        'profile' => [
            'title' => 'My Profile',
            'intro' => 'Update your own administrator details and password.',
            'steps' => [
                'Change "Full Name", "Email" or "Phone" under "Admin Details".',
                'Upload a new "Profile Image" if you wish.',
                'To change your password, fill "Password" and "Password Confirmation".',
                'Click "Save".',
            ],
            'tips' => [
                'Leave the password fields empty to keep your current password.',
            ],
        ],
        'reports' => [
            'title' => 'Financial Reports',
            'intro' => 'Revenue, commission, fees, VAT and marketer payouts per country.',
            'steps' => [
                'Choose a period with "From" / "To" or a shortcut such as "This Month", then click "Apply".',
                'Switch between "Native Currencies" and "Consolidated (USD estimate)".',
                'Scroll down for campaign fees and zone subsidies.',
                'Download the figures with "Export CSV", "Export Excel" or "Export Word".',
            ],
            'tips' => [
                'USD totals are estimates based on the exchange rates at the bottom.',
            ],
        ],
        'returns' => [
            'title' => 'Returns',
            'intro' => 'Track every customer return request from approval to refund.',
            'steps' => [
                'Use the status tabs (Pending, Pickup Scheduled, Received…) to find returns at each stage.',
                'Search by return #, order #, customer or vendor, or filter by vendor and date.',
                'Open a return to approve, reject, schedule pickup or record the inspection.',
            ],
            'tips' => [],
        ],
        'returns.show' => [
            'title' => 'Return Details',
            'intro' => 'Review one return request and move it through each step until the refund.',
            'steps' => [
                'Check the items, quantities, reason and "Evidence" photos.',
                'Click "Approve Return" or "Reject Return" (a "Rejection Reason" is required).',
                'Use "Schedule Pickup", then "Mark as Received" when the item reaches the warehouse.',
                'Click "Inspect Return" and choose the "Inspection Outcome" to trigger the right refund.',
            ],
            'tips' => [
                'The customer and vendor are notified automatically at each step.',
            ],
        ],
        'reviews' => [
            'title' => 'Reviews',
            'intro' => 'Moderate customer reviews across all products before or after they are published.',
            'steps' => [
                'Start with the "AI Flagged" card.',
                'Filter by status, country, listing type, rating or date.',
                'Tick reviews and use "Approve all", "Reject all" or "Delete all", or open one review.',
                'In a review, click "Approve & Publish" or "Reject Review".',
            ],
            'tips' => [
                'The rejection note is internal and is not shown to the customer.',
            ],
        ],
        'roles' => [
            'title' => 'Roles',
            'intro' => 'Define which admin pages and actions each team role can use.',
            'steps' => [
                'Click "Create Role" or "Edit" next to an existing role.',
                'Enter the "Role Name" in lowercase letters, numbers and underscores.',
                'Search the permissions list and tick what the role needs ("Select all" per group).',
                'Click "Save Changes", then assign the role to admins under Admins.',
            ],
            'tips' => [
                'The super_admin role cannot be edited; it always has all permissions.',
            ],
        ],
        'settings' => [
            'title' => 'System Settings',
            'intro' => 'Platform-wide configuration grouped by category.',
            'steps' => [
                'Pick a category on the left: "General", "Business Info", "Orders", "Vendors", "Customers", "Marketers"…',
                'Change the values you need.',
                'Click the save button at the bottom of the category.',
            ],
            'tips' => [
                'Changes apply immediately after saving; use "Clear Cache" only if a change does not appear.',
            ],
        ],
        'shipping' => [
            'title' => 'Weight Slabs',
            'intro' => 'Extra shipping fees charged by parcel weight, per shipping method and country.',
            'steps' => [
                'Filter by "Shipping Method" and "Country", then click "Apply".',
                'Click "Add Slab".',
                'Set "Min Weight (kg)", "Max Weight (kg)" (or "Open-ended") and the "Extra Fee".',
                'Click "Save".',
            ],
            'tips' => [
                'Check "All Slabs Reference" to make sure ranges do not overlap or leave gaps.',
            ],
        ],
        'shipping-companies' => [
            'title' => 'Shipping Companies',
            'intro' => 'Carrier companies that deliver orders and use the carrier portal.',
            'steps' => [
                'Click "Add Company" and fill "Company Name", "Contact Email", "Home Country" and "Served Countries".',
                'Leave "Private Shipping Company" empty for a public carrier, or pick one vendor.',
                'Approve pending companies with "Approve"; use "Suspend" to block one.',
                'Open "View" to add supervisors.',
            ],
            'tips' => [
                'Use "Fallback Rules" to choose which carrier delivers to cities no one else serves.',
            ],
        ],
        'shipping-methods' => [
            'title' => 'Shipping Methods',
            'intro' => 'Delivery options shown at checkout, such as standard or express.',
            'steps' => [
                'Click "New Shipping Method" or "Edit".',
                'Set the name, code, "Min Days" / "Max Days", "Handling time (hours)" and "Order cutoff time".',
                'Optionally set a badge label, colours and icon, and check the "Preview".',
                'Click "Save".',
            ],
            'tips' => [
                'The code cannot be changed after creation. Lower "Display priority" numbers appear first.',
            ],
        ],
        'shipping-settings' => [
            'title' => 'Shipping Settings',
            'intro' => 'Carriers, shipping rates and per-country shipping options.',
            'steps' => [
                'In "Carriers", click "New Carrier", fill the API details, then "Save Carrier".',
                'Click "Test" to check a carrier connection.',
                'For a rate, choose method and "Destination Zone", set "Base Fee", then "Save Rate".',
                'Use "Country Settings" to set the "Free shipping threshold" per country.',
            ],
            'tips' => [
                'Credentials are stored encrypted; leave them blank to keep the existing ones.',
            ],
        ],
        'shipping-subsidies' => [
            'title' => 'Shipping Subsidies',
            'intro' => 'Share the extra delivery cost of hard-to-reach zones between Nawy and vendors.',
            'steps' => [
                'Click "Create New Subsidy".',
                'Choose the warehouse, zone and method, then set "Subsidy Cap" and "Max Subsidy Weight".',
                'Under "Gap Split", choose "Percentage" or "Fixed amount" and set the vendor and admin shares.',
                'Click "Save".',
            ],
            'tips' => [
                'Weight is in grams; leave "Max Subsidy Weight" empty for no weight cap.',
            ],
        ],
        'shipping-subsidies.alerts' => [
            'title' => 'Vendor Zone Alerts',
            'intro' => 'Requests from vendors to subsidise delivery to exceptional zones near their warehouses.',
            'steps' => [
                'Review each pending alert and the "Reported carrier fee".',
                'Set the "Shipping Method", carrier fees and "Admin Cap per Delivery" for each zone.',
                'Click "Accept & Create All Records", or reject with a "Rejection Reason".',
            ],
            'tips' => [
                'Use "Apply to all" to copy one zone or method to every row.',
            ],
        ],
        'shipping-zones' => [
            'title' => 'Shipping Zones & Rates',
            'intro' => 'Group cities into zones and price shipping per zone.',
            'steps' => [
                'Choose a country, then "+ Add zone" or select a zone.',
                'Click "Assign cities" to put cities in the zone.',
                'Click "+ Add rate" to set the price per shipping method.',
                'Open "Distance pricing" to set distance tiers, then save.',
            ],
            'tips' => [
                'Cities not in any zone get no shipping price.',
                'Test prices with "Rate calculator".',
            ],
        ],
        'static-pages' => [
            'title' => 'Static Pages',
            'intro' => 'Fixed content pages such as About Us, Terms and Privacy Policy.',
            'steps' => [
                'Click "New Page" or edit an existing page.',
                'Write the "Title" and content in English and Arabic; set the "Slug".',
                'Under "Visibility", choose country and "Shown on", and tick "Active".',
                'Tick "Show in footer" and pick a "Footer group" to link it in the footer, then "Save".',
            ],
            'tips' => [
                'Business placeholders fill phone, email and address automatically.',
            ],
        ],
        'store-staff' => [
            'title' => 'Store staff',
            'intro' => 'Cashiers, supervisors and managers who sign in to the POS panel.',
            'steps' => [
                'Click "Add staff member".',
                'Enter "Name" and "Phone (sign-in)" with the country code.',
                'Choose the "Role", set a "Password" and "Approval PIN".',
                'Tick the "Stores" this person works in and click "Save".',
            ],
            'tips' => [],
        ],
        'stores' => [
            'title' => 'Stores',
            'intro' => 'Nawy branches that sell in person through the POS panel.',
            'steps' => [
                'Click "Add store".',
                'Fill country, a short unique "Code", Arabic and English names, city and address.',
                'Choose the "Stock warehouse" the branch sells from.',
                'Tick "Store is active (staff can sell)" and click "Save".',
            ],
            'tips' => [
                'Add cashiers under Store staff before the branch can sell.',
            ],
        ],
        'subscriptions' => [
            'title' => 'Subscriptions',
            'intro' => 'Vendor subscription plans in effect, their status and monthly revenue.',
            'steps' => [
                'Filter by status or plan to find a vendor subscription.',
                'Click "Subscribe Vendor" to put a vendor on a plan.',
                'Open a subscription to see invoices, "Mark Paid" or "Cancel Subscription".',
            ],
            'tips' => [],
        ],
        'subscriptions.plans' => [
            'title' => 'Subscription Plans',
            'intro' => 'Monthly packages vendors can subscribe to.',
            'steps' => [
                'Click "+ New Plan".',
                'Fill names and descriptions in both languages, price and currency.',
                'Set "Max Listings", "Commission Discount %" and "Free Shipping Included".',
                'Click "Save Plan"; use "Activate" / "Deactivate" to show or hide it.',
            ],
            'tips' => [
                'Price is in the smallest currency unit, e.g. 5000 = 50.',
            ],
        ],
        'support-tickets' => [
            'title' => 'Support Tickets',
            'intro' => 'Support requests from customers and sellers.',
            'steps' => [
                'Filter by status, category, priority or "Assigned To"; start with "Urgent" and "Unassigned".',
                'Open a ticket and assign it to an agent.',
                'Write your reply and click "Send Reply", or "Send & Close" when done.',
                'Use "Internal note" for messages only admins can see.',
            ],
            'tips' => [
                'Closed tickets must be reopened before you can reply.',
            ],
        ],
        'transactions' => [
            'title' => 'Transactions',
            'intro' => 'All payment gateway transactions: payments, captures, refunds and chargebacks.',
            'steps' => [
                'Search by gateway ID or order number, or filter by type, status and date.',
                'Open a transaction to see amounts, gateway fees and the raw response.',
                'For bank transfers, check the proof and click "Confirm Bank Transfer" or "Reject".',
            ],
            'tips' => [
                'Pending customer refunds are handled in "Refund Queue".',
            ],
        ],
        'transactions.refunds' => [
            'title' => 'Refund Queue',
            'intro' => 'Approve or reject pending customer refund requests.',
            'steps' => [
                'Filter by status or search by order number or customer.',
                'Check the amount, reason and whether the vendor is charged.',
                'Approve the refund to queue it for processing, or reject it with an optional reason.',
            ],
            'tips' => [],
        ],
        'trash' => [
            'title' => 'Trash',
            'intro' => 'Deleted items that can still be restored before they are removed for good.',
            'steps' => [
                'Filter by type, risk, country or who deleted it.',
                'Open an item to see where it will reappear and what is not restored automatically.',
                'Resolve any conflicts shown, then click "Restore".',
            ],
            'tips' => [
                'Items with a financial risk ask you to type the item name to confirm.',
                'Set how long items are kept in "Keep deleted items (days)".',
            ],
        ],
        'travel' => [
            'title' => 'Travel',
            'intro' => 'Reference data and requests for the travel marketplace.',
            'steps' => [
                'Use the Travel menu to open agencies, packages, bookings, countries, cities, inclusions or categories.',
                'Click "Add" on list pages to create entries, or "Edit" to update them.',
                'Approve or reject agency change requests from their detail page.',
            ],
            'tips' => [
                'Rejecting a change request requires a note explaining why.',
            ],
        ],
        'travel.bookings' => [
            'title' => 'Travel Bookings',
            'intro' => 'Oversight of all customer travel bookings.',
            'steps' => [
                'Check the totals at the top, then browse the bookings list.',
                'Open a booking to see the customer, travelers and total amount.',
                'Check "Contract Signed" and open the passport file when needed.',
            ],
            'tips' => [],
        ],
        'travel.packages' => [
            'title' => 'Travel Packages',
            'intro' => 'Review, approve and manage packages created by travel agencies.',
            'steps' => [
                'Start with "Pending Review" and "Urgent (depart ≤7d)".',
                'Open a package and check trip details, price, seats and inclusions.',
                'Click "Approve & Publish", or "Return Package to Agency" with a reason.',
                'Use "Mark Expired" for trips that should no longer be sold.',
            ],
            'tips' => [],
        ],
        'vendor-applications' => [
            'title' => 'Vendor Applications',
            'intro' => 'Onboarding applications from new sellers waiting for approval.',
            'steps' => [
                'Click "Auto-assign to me" to take the oldest unassigned application.',
                'Filter by status, country or waiting days; handle "Waiting > 5 days" first.',
                'Click an application to review it.',
            ],
            'tips' => [],
        ],
        'vendor-applications.show' => [
            'title' => 'Review Application',
            'intro' => 'Check one seller\'s business details, documents and bank account, then decide.',
            'steps' => [
                'Click "Start Review" and "Assign to me".',
                'Open each document and click "Verify" or "Reject" (a reason is required).',
                'Click "Verify Bank Account".',
                'When every "Review Checklist" item is done, click "Approve Application", "Request More Information" or "Reject Application".',
            ],
            'tips' => [
                'Required documents: Business License, Tax Certificate and Owner ID.',
            ],
        ],
        'vendor-change-requests' => [
            'title' => 'Vendor Change Requests',
            'intro' => 'Changes vendors ask to make to locked parts of their profile.',
            'steps' => [
                'Filter by status, section or vendor.',
                'Open a request to compare "Current Data" with "Requested Data".',
                'Click "Approve" to apply the change, or "Reject" with a note.',
            ],
            'tips' => [
                'A note is required to reject.',
            ],
        ],
        'vendor-document-types' => [
            'title' => 'Document Types',
            'intro' => 'The documents vendors must or may upload during onboarding.',
            'steps' => [
                'Click "New Document Type".',
                'Enter a "Code (slug)" and names in English and Arabic.',
                'Set "Accepted File Types", "Max File Size (KB)" and whether it "Requires Expiry Date".',
                'Mark it "Mandatory" or "Optional" and save.',
            ],
            'tips' => [],
        ],
        'vendor-listings' => [
            'title' => 'Vendor Listings',
            'intro' => 'Offers that vendors created on catalog products, across all countries.',
            'steps' => [
                'Use the status tabs, e.g. "Pending Review", to find listings that need action.',
                'Click "View" to see price, shipping methods and price history.',
                'Click "Edit" to change status, warehouse, shipping or ship-to countries.',
            ],
            'tips' => [
                'FBN stock is managed by Nawy: vendors cannot adjust it themselves; they send inbound shipments or request a withdrawal.',
            ],
        ],
        'vendor-listings.edit' => [
            'title' => 'Edit Vendor Listing',
            'intro' => 'Change the status and fulfilment settings of one vendor listing.',
            'steps' => [
                'Choose the "Status" and the "Warehouse".',
                'Pick a "Primary Shipping Method" or keep the category default.',
                'For made-to-order items, set "Preparation days (made to order)".',
                'Click "Save", then tick other countries under "Ships To" and "Save Ships-To Destinations".',
            ],
            'tips' => [
                'Fields marked * are required and are highlighted if missing.',
            ],
        ],
        'vendor-product-certifications' => [
            'title' => 'Product Certifications',
            'intro' => 'Certificates vendors upload for products that need local approval.',
            'steps' => [
                'Start with the "Pending" tab and filter by country.',
                'Open a certificate and click "Download File" to check it.',
                'Click "Approve" (optionally set an expiry date) or "Reject" with a reason.',
            ],
            'tips' => [
                'Use "Approve Selected" to approve several at once.',
            ],
        ],
        'vendors' => [
            'title' => 'Vendors',
            'intro' => 'All seller accounts on the platform.',
            'steps' => [
                'Search by store name or email and filter by status, country or account manager.',
                'Tick vendors for "Bulk Suspend", "Bulk Reactivate", "Place Hold" or "Assign Manager".',
                'Click "View" to open a vendor\'s full profile.',
            ],
            'tips' => [
                'New sellers waiting for approval are in "Application Queue".',
            ],
        ],
        'vendors.show' => [
            'title' => 'Vendor Details',
            'intro' => 'Everything about one seller: profile, documents, bank, strikes, performance and payouts.',
            'steps' => [
                'Use the tabs to see documents, bank accounts, strikes, orders and payouts.',
                'Click "Edit" on the profile to change commission, payout schedule or store details.',
                'Set "Countries you ship to" and click "Save countries".',
                'Use "Issue Strike", "Lock Section" or "Suspend Vendor" when needed.',
            ],
            'tips' => [
                'Locked sections can only be changed by the vendor through a change request.',
            ],
        ],
        'vouchers' => [
            'title' => 'Vouchers',
            'intro' => 'Fixed-value voucher codes customers redeem at checkout.',
            'steps' => [
                'Click "Create Voucher" for one code, or "Bulk Generate" for many codes with a "Code Prefix".',
                'Search by code or name, and filter by country or status.',
                'Use "Toggle" to activate or deactivate, and "Download barcode" for printing.',
                'Click "View" to see redemptions.',
            ],
            'tips' => [],
        ],
        'vouchers.create' => [
            'title' => 'New Voucher',
            'intro' => 'Create a voucher code with a fixed value and its limits.',
            'steps' => [
                'Enter the "Code", "Name" and titles in English and Arabic.',
                'Set the "Amount" and "Currency".',
                'Under "Restrictions", choose the country and "Customer Eligibility".',
                'Set "Total Usage Limit", "Per Customer Limit", "Valid From" / "Valid Until", then "Create Voucher".',
            ],
            'tips' => [
                'Leave a limit blank for unlimited use.',
            ],
        ],
        'wallets' => [
            'title' => 'Wallets',
            'intro' => 'Balances of all platform wallets.',
            'steps' => [
                'Find the wallet by owner, type or currency in the list.',
                'Click "View" to see transaction history.',
                'Use "Manual Adjustment" to credit or debit with a reason, or "Freeze" to block it.',
            ],
            'tips' => [
                'Every manual adjustment is recorded in the transaction history.',
            ],
        ],
        'wallets.withdrawals' => [
            'title' => 'Withdrawal Requests',
            'intro' => 'Requests from wallet owners to transfer their balance to their bank.',
            'steps' => [
                'Start with the "Pending" tab.',
                'Check the owner, bank, IBAN and amount.',
                'Click "Approve" or "Reject" (with a reason).',
                'After the bank transfer is done, click "Mark Processed".',
            ],
            'tips' => [],
        ],
        'warehouses' => [
            'title' => 'Warehouses',
            'intro' => 'Nawy FBN fulfilment centres and seller-owned warehouses.',
            'steps' => [
                'Filter by type (Platform FBN, Seller-Owned, Third-Party) or status.',
                'Click "Add Warehouse" and fill name, code, type, country and capacity.',
                'For FBN warehouses, set free storage days and the daily overage fee.',
                'Open a warehouse to see stock, movements and transfers.',
            ],
            'tips' => [
                'FBN stock is managed by Nawy: vendors send inbound shipments or request a withdrawal, they cannot adjust it.',
            ],
        ],
        'warehouses.show' => [
            'title' => 'Warehouse Details',
            'intro' => 'Stock, movements, transfers and vendor limits for one warehouse.',
            'steps' => [
                'Check capacity and the "Low Stock" / "Out of Stock" counts.',
                'In "Inventory", filter by vendor and use "Adjust Inventory" to correct quantities with a reason.',
                'Review "Recent Movements" and click "+ New Transfer" to move stock.',
                'Set "Vendor Limits" and "Daily Overage Fees" in their tabs.',
            ],
            'tips' => [],
        ],
        'warehouses.transfers' => [
            'title' => 'Inventory Transfers',
            'intro' => 'Track stock moving between warehouses.',
            'steps' => [
                'Filter by status: Pending, In Transit, Received or Cancelled.',
                'Open a transfer and click "Ship Transfer" with carrier and tracking number.',
                'When it arrives, enter "Qty Received" and click "Confirm Receipt".',
            ],
            'tips' => [],
        ],
        'warehouses.transfers.create' => [
            'title' => 'New Inventory Transfer',
            'intro' => 'Move stock from one warehouse to another.',
            'steps' => [
                'Choose the "Source Warehouse" and "Destination Warehouse".',
                'Optionally pick a vendor and set "Expected Arrival".',
                'Click "+ Add Item", enter the listing ID / SKU and "Qty Requested".',
                'Click "Create Transfer".',
            ],
            'tips' => [
                'Stock leaves the source only when the transfer is shipped.',
            ],
        ],
        'warranty-claims' => [
            'title' => 'Warranty Claims',
            'intro' => 'Customer warranty claims on delivered products.',
            'steps' => [
                'Filter by status or listing type and open a claim.',
                'Check the evidence files and reply to the customer.',
                'Change the status to approve or reject the claim.',
                'Click "Resolve Claim", choose the "Outcome" (Repair, Replace, Refund) and add notes.',
            ],
            'tips' => [
                'A claim must be approved before it can be resolved.',
            ],
        ],
        'warranty-plans' => [
            'title' => 'Warranty Plans',
            'intro' => 'Extended warranty plans customers can buy with products.',
            'steps' => [
                'Click "Create Warranty Plan".',
                'Enter the name and features in English and Arabic.',
                'Choose the "Category", "Duration (months)" and "Price Type" (flat or percentage).',
                'Set country restrictions and click "Create Plan".',
            ],
            'tips' => [],
        ],
        'warranty-purchases' => [
            'title' => 'Warranty Purchases',
            'intro' => 'All warranty plans bought by customers.',
            'steps' => [
                'Browse the purchases list.',
                'Open one to see coverage dates, the order item and any related claim.',
                'Open the summary page for revenue by month and by plan.',
            ],
            'tips' => [],
        ],
        'wishlist' => [
            'title' => 'Wishlists',
            'intro' => 'Read-only view of customer wishlist groups and their items.',
            'steps' => [
                'Search by customer name or email.',
                'Filter public or private lists and by date.',
                'Open a group to see its products and prices.',
            ],
            'tips' => [],
        ],
    ],
    'partner' => [
        'fbn-removals' => ['title' => 'FBN withdrawals', 'intro' => 'Stock you asked to take back from Nawy warehouses, and the removal fee of each request.', 'steps' => ['Open a listing and click "Request withdrawal" next to the Nawy-managed stock.', 'Follow each request\'s status here: pending, approved, completed or rejected.', 'Cancel a request while it is still pending if you change your mind.'], 'tips' => ['The fee is shown before you submit.']],
        'fbn-removals.create' => ['title' => 'Withdraw stock from a Nawy warehouse', 'intro' => 'Ask Nawy to send stock back to you; a removal fee applies.', 'steps' => ['Enter the quantity (up to the available stock).', 'Check the fee quote, then choose "Deduct from my statement" or "Pay now (wallet)".', 'Enter the delivery address and click "Submit withdrawal request".'], 'tips' => ['The units stay reserved while Nawy reviews the request.']],
        'loyalty-sales' => ['title' => 'Nawy loyalty sale (in person)', 'intro' => 'Sell in your shop to a customer who asks "do you take Nawy?": they earn Nawy points and can pay part with points.', 'steps' => ['Scan or type the customer\'s Nawy card QR, or their phone and the code they receive.', 'Enter the amount paid and, optionally, the points to spend.', 'Click "Complete sale".'], 'tips' => ['Points spent are paid back to you by Nawy on your next payout.']],
        'ai.usage' => ['title' => 'AI usage & charges', 'intro' => 'Your free monthly AI credits and what you pay after they run out.', 'steps' => ['Check free credits left and paid uses this month at the top.', 'Read "How AI usage is charged" for the current rule and limits.', 'See each charge in the table below.'], 'tips' => ['Charges are deducted from your next payout statement.']],
        '_default' => [
            'title' => 'Seller panel',
            'intro' => 'This is your Nawy seller panel, where you run your store, products, orders and money.',
            'steps' => [
                'Use the side menu to open a section, or press Ctrl+K to search the menu.',
                'Use the filters above each table to narrow the list.',
                'Click a row or "View" to open its details.',
            ],
            'tips' => [
                'Fields marked * are required; missing ones are highlighted when you save.',
                'Stuck? Open "Support" and create a ticket.',
            ],
        ],
        'ad-bookings' => [
            'title' => 'My Ad Bookings',
            'intro' => 'Ad slots you booked and their review, payment and run status.',
            'steps' => [
                'Filter by status, e.g. "In review" or "Awaiting payment".',
                'Open a booking to see the creative and spend.',
                'Click "Pay now" when payment is due.',
            ],
            'tips' => [],
        ],
        'ad-slots' => [
            'title' => 'Nawy Ads',
            'intro' => 'Book ad spaces on Nawy pages such as the homepage, search and cart.',
            'steps' => [
                'Filter by surface and pricing model.',
                'Click "Book" on a slot.',
                'Choose the creative, dates and budget, then complete the booking.',
            ],
            'tips' => [
                'Check the "Required size" before uploading your design.',
            ],
        ],
        'ads' => [
            'title' => 'Ads',
            'intro' => 'Sponsored product campaigns you pay for per click or per 1000 views.',
            'steps' => [
                'Click "New Campaign".',
                'Choose the "Pricing Model" and "Targeting Type", then set the budget and bid.',
                'Follow results and pause or resume campaigns from the list.',
            ],
            'tips' => [
                'New campaigns stay "Pending Review" until Nawy approves them.',
            ],
        ],
        'ai' => [
            'title' => 'AI Tools',
            'intro' => 'Improve a listing with AI-enhanced images and a promo video.',
            'steps' => [
                'Click "Enhance with AI" on a product image.',
                'Compare the result, then "Apply" or "Discard".',
                'Write a "Prompt" and click "Generate Video" for a promo video.',
            ],
            'tips' => [
                'Each action uses AI credits; your balance is shown at the top.',
            ],
        ],
        'bank-accounts' => [
            'title' => 'Bank Accounts',
            'intro' => 'The bank accounts Nawy pays your earnings into.',
            'steps' => [
                'Click "Add Bank Account".',
                'Enter "Account Holder Name", "Bank Name", IBAN and currency, then click "Add Account".',
                'Click "Set as Primary" on the account that should receive payouts.',
            ],
            'tips' => [
                'New accounts stay "Under Review" until Nawy verifies them.',
            ],
        ],
        'brand-requests' => [
            'title' => 'Brand Requests',
            'intro' => 'Ask Nawy to add a brand that is missing from the brand list.',
            'steps' => [
                'Fill "Brand name (English)" and "Brand name (Arabic)".',
                'Add the "Website" and upload the "Logo" (JPG, PNG or WEBP, up to 2 MB).',
                'Add "Notes for the reviewer" and click "Submit request".',
                'Follow the "Status" in the table below.',
            ],
            'tips' => [
                'You are notified when the request is reviewed; if rejected, the reason is shown.',
            ],
        ],
        'campaign-proposals' => [
            'title' => 'Campaign proposals',
            'intro' => 'Campaigns you propose to Nawy, with discounts and the fee you offer.',
            'steps' => [
                'Click "Propose a campaign".',
                'Follow each proposal in the "Status" column.',
                'Click "View" to see Nawy reply.',
            ],
            'tips' => [],
        ],
        'campaign-proposals.create' => [
            'title' => 'Propose a campaign',
            'intro' => 'Suggest a promotion campaign for Nawy to run with your products.',
            'steps' => [
                'Enter the "Campaign title", "Campaign type", "Start date" and duration.',
                'Click "Add product" and set the discount for each item.',
                'Choose the "Fee you offer" and, if needed, request a banner.',
                'Click "Save draft" or "Submit to Nawy".',
            ],
            'tips' => [],
        ],
        'change-requests' => [
            'title' => 'Change Requests',
            'intro' => 'Changes you asked for to your store, business, contact or bank data.',
            'steps' => [
                'Check each request in the "Status" column.',
                'Read the "Admin Note" if a request was rejected.',
                'Click "Cancel" to withdraw a request still pending.',
            ],
            'tips' => [
                'New requests are made from "My Profile" with "Request Change".',
            ],
        ],
        'city-surcharges' => [
            'title' => 'Warehouse Shipping Surcharges',
            'intro' => 'Extra shipping amounts added for orders sent from a given warehouse.',
            'steps' => [
                'Click "Add Warehouse Surcharge".',
                'Choose the "Warehouse" and enter the "Extra Shipping Amount".',
                'Click "Save".',
            ],
            'tips' => [],
        ],
        'claims' => [
            'title' => 'Carrier Claims',
            'intro' => 'Claims you raise against a carrier for lost, damaged or late shipments.',
            'steps' => [
                'Click "+ New Claim" to report a problem shipment.',
                'Follow each claim in the "Status" column.',
                'Click "View" to see the "Resolution" and the amount compensated.',
            ],
            'tips' => [],
        ],
        'claims.create' => [
            'title' => 'Submit a Claim',
            'intro' => 'Report a shipment problem so the carrier can compensate you.',
            'steps' => [
                'Choose the "Shipment" and the "Claim Type".',
                'Write a clear "Description" (at least 20 characters).',
                'Enter the "Claimed Amount" and attach evidence photos.',
                'Click "Submit Claim".',
            ],
            'tips' => [
                'Fields marked * are required and are highlighted if missing.',
            ],
        ],
        'classifieds' => [
            'title' => 'My Classifieds',
            'intro' => 'Your classified ads in the open market, outside the regular catalog.',
            'steps' => [
                'Click "Create Listing" and fill in the ad details.',
                'Upload the required files when asked.',
                'Follow the "Status" column and open an ad to read buyer inquiries.',
            ],
            'tips' => [
                'Some categories need a contract first ("Pending Contract").',
            ],
        ],
        'contracts' => [
            'title' => 'Contracts',
            'intro' => 'Contracts you must sign for your categories, and the ones you signed.',
            'steps' => [
                'Open "Pending Contracts" and read each contract.',
                'Type your full name as a signature, tick "I have read and accept" and submit.',
                'Use "Contract History" to view or download signed copies.',
            ],
            'tips' => [
                'Some products cannot be listed until the category contract is signed.',
            ],
        ],
        'coupon-participation' => [
            'title' => 'Coupon Participation Invitations',
            'intro' => 'Nawy coupons you can join, and coupons that already target your store.',
            'steps' => [
                'Review "Open Invitations" and their "Minimum fee" and deadline.',
                'Choose to pay by "Wallet" or "Bank Transfer" (attach the proof).',
                'Click "Submit Request" and follow it in "My Requests".',
            ],
            'tips' => [],
        ],
        'coupons' => [
            'title' => 'Coupons',
            'intro' => 'Discount codes you create for your own products.',
            'steps' => [
                'Click "New Coupon" to create a code.',
                'Open a coupon to edit it or view "Coupon Performance".',
            ],
            'tips' => [],
        ],
        'coupons.create' => [
            'title' => 'New Coupon',
            'intro' => 'Create a discount code for your store or for selected products.',
            'steps' => [
                'Enter the "Code" and "Name", then choose the "Type" and "Value".',
                'Choose the "Scope": store-wide or "Specific products".',
                'Set limits such as "Min. order amount" and "Total usage limit".',
                'Set "Valid from" and "Valid until", then click "Create coupon".',
            ],
            'tips' => [
                'Fields marked * are required and are highlighted if missing.',
            ],
        ],
        'dashboard' => [
            'title' => 'Dashboard',
            'intro' => 'A daily summary of your sales, orders, stock and store health.',
            'steps' => [
                'Check the red banner first and click "View Urgent Orders" for orders close to their shipping deadline.',
                'Use "Quick Actions" to process orders, add a product or update inventory.',
                'Review "Recent Orders" and click "View All" for the full list.',
            ],
            'tips' => [
                '"Active Strikes" and "Store Rating" affect your visibility; keep shipping on time.',
            ],
        ],
        'developer' => [
            'title' => 'Developer API',
            'intro' => 'API tokens to connect your own systems to your Nawy store.',
            'steps' => [
                'Click "Generate Token" and enter a "Token Name".',
                'Copy the token right away; it is shown only once.',
                'Send it as a Bearer token, as shown in "How to authenticate".',
            ],
            'tips' => [
                'Revoke a token at once if it leaks.',
            ],
        ],
        'disputes' => [
            'title' => 'Disputes',
            'intro' => 'Cases where a customer asked Nawy to step in on an order.',
            'steps' => [
                'Open a dispute with status "Open" first.',
                'Read the customer reason and evidence.',
                'Reply with your side and upload your own evidence.',
            ],
            'tips' => [
                'Answer quickly: unanswered disputes are escalated and usually decided for the buyer.',
            ],
        ],
        'exceptional-zone-alerts' => [
            'title' => 'Exceptional Zones',
            'intro' => 'Tell Nawy when a carrier charges you extra for certain cities.',
            'steps' => [
                'Click "Alert Admin".',
                'Choose the "Warehouse", then the "Cities" and the "Carrier".',
                'Enter the "Carrier Fee You Pay" and click "Submit Alert".',
                'Follow replies in "Alert History".',
            ],
            'tips' => [],
        ],
        'finance' => [
            'title' => 'Finance',
            'intro' => 'Your sales report and the full log of money movements.',
            'steps' => [
                'Pick the period you want to review.',
                'Check totals for sales, refunds, payouts and campaign costs.',
                'Click "Export CSV" or "Export Excel" to download.',
            ],
            'tips' => [],
        ],
        'flash-sales' => [
            'title' => 'Flash Sales',
            'intro' => 'Time-limited Nawy sales you can join with your products.',
            'steps' => [
                'Open a sale under "Open for Submission".',
                'Click "Submit Product" and give at least the "Min Discount".',
                'Track your items in "My Submissions".',
                'During the sale, click "Follow Stats" for live results.',
            ],
            'tips' => [
                'Submit before the "Submission Deadline"; late submissions are not accepted.',
            ],
        ],
        'fulfillment' => [
            'title' => 'Fulfillment',
            'intro' => 'Your listings by fulfillment model, and FBN stock sent to Nawy.',
            'steps' => [
                'Open your model tab: FBN, FBP, FBM or Marketplace.',
                'For FBN, click "+ New Inbound Request".',
                'Choose the listing, "Warehouse" and "Quantity to Send", then "Submit Request".',
                'Track requests and storage fees in their tabs.',
            ],
            'tips' => [
                'FBN stock is managed by Nawy and rises only when Nawy receives your shipment; to take stock out, ask Nawy for a withdrawal.',
            ],
        ],
        'inventory' => [
            'title' => 'Inventory',
            'intro' => 'Stock levels for all your listings across warehouses.',
            'steps' => [
                'Use the tabs "All", "Low Stock" and "Out of Stock".',
                'Search by product name or SKU.',
                'Click "Adjust Stock", enter +/- quantity and a "Reason", then "Confirm".',
            ],
            'tips' => [
                'FBN stock is managed by Nawy and cannot be adjusted here; send an inbound shipment or ask Nawy for a withdrawal.',
            ],
        ],
        'legal' => [
            'title' => 'Legal documents',
            'intro' => 'Your seller agreement and collaboration agreements with marketers.',
            'steps' => [
                'Read the "Seller Agreement in force".',
                'If a new version is announced, click "Review and accept".',
                'Open "Collaboration agreements" to see what you signed with marketers.',
            ],
            'tips' => [],
        ],
        'listings' => [
            'title' => 'Listings',
            'intro' => 'Your offers on Nawy: price, stock, status and fulfillment for each product.',
            'steps' => [
                'Click "Add Listing" to sell a product from the catalog.',
                'Use the status tabs, e.g. "Pending", "Rejected" or "Low Stock".',
                'Use "Edit Price" for a quick price change, or open a listing for full details.',
                'Select rows to "Activate", "Pause" or "Archive" them in bulk.',
            ],
            'tips' => [
                'Product not in the catalog? Click "Request a new product".',
            ],
        ],
        'listings.create' => [
            'title' => 'Add Product Listing',
            'intro' => 'Sell a catalog product with your price, stock and shipping data.',
            'steps' => [
                'Search for the product and choose the variant.',
                'Set "Price", "Country", "Condition" and "Fulfillment Model".',
                'Enter packed weight and size under "Shipping & Dimensions".',
                'Choose the "Warehouse" and "Initial Quantity", then click "Create Listing".',
            ],
            'tips' => [
                'Made-to-order? Set "Preparation days (made to order)". Missing required fields (*) are highlighted.',
                'FBN stock is added only when Nawy receives your shipment.',
            ],
        ],
        'listings.edit' => [
            'title' => 'Edit Listing',
            'intro' => 'Change the price, data and shipping details of one listing.',
            'steps' => [
                'If the listing was rejected, read the "Rejection reason" at the top and fix it.',
                'Update "Listing Data" and "Shipping & Dimensions" as needed.',
                'Set "Marketing Commissions" if marketers promote this product.',
                'Click "Save changes", or "Save & resubmit for review" for rejected listings.',
            ],
            'tips' => [
                'FBN prices below the category minimum mean you pay the delivery fee.',
            ],
        ],
        'listings.show' => [
            'title' => 'Listing Details',
            'intro' => 'Everything about one listing: stock per warehouse, history and actions.',
            'steps' => [
                'Check "Inventory by Warehouse" and "Stock History".',
                'Use "Adjust Stock" for your own warehouses, choosing a reason.',
                'Use "Update Price" or "Change Shipping Method" from "Actions".',
                'Add "Custom Order Fields" or link a size guide if needed.',
            ],
            'tips' => [
                'FBN stock shows "Managed by Nawy": you cannot adjust it. Send an inbound shipment, or ask Nawy for a withdrawal.',
            ],
        ],
        'marketer-campaigns' => [
            'title' => 'My Campaigns',
            'intro' => 'Campaigns where influencers and affiliates promote your products for a commission.',
            'steps' => [
                'Click "New Campaign", or start one from a listing.',
                'Follow each campaign status, e.g. "Pending Review".',
                'Open a campaign to see marketers, results and costs.',
            ],
            'tips' => [],
        ],
        'marketer-campaigns.create' => [
            'title' => 'Create Marketer Campaign',
            'intro' => 'Invite marketers to promote one product for a commission.',
            'steps' => [
                'Under "Who will promote it", search and select influencers or open the call to affiliates.',
                'Set the "Max Commission Budget" and an optional end date.',
                'Fill the "Campaign brief" and "Requested Ad Types".',
                'Read and accept the "Collaboration contract", then click "Create Campaign".',
            ],
            'tips' => [
                'Keep enough stock: samples are deducted before the campaign starts.',
            ],
        ],
        'nawy-promotions' => [
            'title' => 'Nawy promotions',
            'intro' => 'Shows whether Nawy is promoting your store and the current promotion fee.',
            'steps' => [
                'Check the "Current promotion fee in your country".',
                'See which promotions are "Live" or "Inactive".',
            ],
            'tips' => [],
        ],
        'notifications' => [
            'title' => 'Notifications',
            'intro' => 'All alerts Nawy sent you: new orders, approvals, rejections and messages.',
            'steps' => [
                'Read the newest notifications at the top.',
                'Click a notification to open the related page.',
                'Mark notifications as read to clear the counter on the bell.',
            ],
            'tips' => [],
        ],
        'offers-market' => [
            'title' => 'Offers market',
            'intro' => 'Publish offers that marketers can claim and promote with their own code.',
            'steps' => [
                'Choose the listing and set "Commission per sale (%)".',
                'Add an "End date" and "Notes for marketers", then click "Publish offer".',
                'Add "Ad materials" and approve or decline "Sample requests".',
            ],
            'tips' => [],
        ],
        'orders' => [
            'title' => 'My Orders',
            'intro' => 'All customer orders for your products, from placement to delivery.',
            'steps' => [
                'Use the status tabs (e.g. "Placed", "Confirmed", "Shipped") or "SLA Urgent" to filter.',
                'Set a date range with "From" and "To", then click "Apply".',
                'Open an order to confirm it, ship it or cancel it.',
            ],
            'tips' => [
                'Watch the "Ship By" column: orders shipped after it count against your SLA.',
            ],
        ],
        'orders.show' => [
            'title' => 'Order details',
            'intro' => 'Process one order: confirm it, ship it and follow it until delivery.',
            'steps' => [
                'Click "Confirm Order" to accept it.',
                'Click "Ship Order", enter the "Tracking Number" if asked, then click "Confirm Shipment".',
                'Follow progress under "Shipment Tracking" and "Status History".',
            ],
            'tips' => [
                'To cancel, click "Cancel Order" and choose a "Cancellation Reason"; cancellations hurt your rating.',
                'Made-to-order items need their preparation days before "Ship By".',
            ],
        ],
        'packaging-supplies' => [
            'title' => 'Packaging Supplies',
            'intro' => 'Order packaging materials from Nawy.',
            'steps' => [
                'Click "+ New Request".',
                'Under "Select Items", choose the supplies and quantities.',
                'Choose a "Delivery Warehouse" or "Ship to my address", then click "Submit Request".',
                'Follow your orders in "My Requests".',
            ],
            'tips' => [],
        ],
        'payment-methods' => [
            'title' => 'Payment Methods',
            'intro' => 'Choose which payment methods your customers can use at checkout.',
            'steps' => [
                'Review the available payment gateways.',
                'Use the switch next to a method to enable or disable it.',
            ],
            'tips' => [
                'Only sellers who ship themselves (FBM) can change this; for others the page is read-only.',
            ],
        ],
        'payouts' => [
            'title' => 'Payouts',
            'intro' => 'Money Nawy transfers to you for completed orders.',
            'steps' => [
                'Check "Earnings This Month" and "Awaiting Transfer".',
                'Review "Payout History" for gross sales, commission and net amount.',
                'Click "Details →" to see the orders in a payout.',
            ],
            'tips' => [
                'Payouts go to your primary bank account under "Bank Accounts".',
            ],
        ],
        'performance' => [
            'title' => 'Performance',
            'intro' => 'Track your sales and the indicators Nawy uses to rate your store.',
            'steps' => [
                'Pick a period: "Week", "Month", "Quarter" or "Custom", then click "Apply".',
                'Review GMV, "Order Count", "Average Order Value" and "SLA Compliance".',
                'Check "Performance Indicators" such as "Return Rate" and "Cancellation Rate".',
                'See which items sell most under "Top 5 Products".',
            ],
            'tips' => [
                'Late shipping lowers "Shipping SLA Compliance" and can lead to strikes.',
            ],
        ],
        'product-certifications' => [
            'title' => 'Product Certifications',
            'intro' => 'Certificates some countries require before your products can be sold there.',
            'steps' => [
                'Find rows marked "Required — Not Uploaded".',
                'Click "Upload Certificate", enter the "Certificate Name" and attach the file.',
                'Click "Submit" and wait for "Approved".',
            ],
            'tips' => [],
        ],
        'product-requests' => [
            'title' => 'Product Requests',
            'intro' => 'Products you asked Nawy to add to the catalog.',
            'steps' => [
                'Click "Request a new product" for an item you cannot find.',
                'Follow each request in the "Status" column.',
                'Click "View" to see details or the "Rejection reason".',
            ],
            'tips' => [
                'After approval, add your listing for the new product from "Listings".',
            ],
        ],
        'product-requests.create' => [
            'title' => 'Request a new product',
            'intro' => 'Ask Nawy to add a missing product to the catalog.',
            'steps' => [
                'Enter the product name in English and Arabic.',
                'Choose the "Category" and "Brand"; if the brand is missing, type it in "Brand name (if not listed)".',
                'Add the "Barcode (GTIN)", "Description" and "Product images".',
                'Click "Submit request".',
            ],
            'tips' => [
                'Fields marked * are required and are highlighted if missing.',
            ],
        ],
        'profile' => [
            'title' => 'My Profile',
            'intro' => 'Your store data, documents, ship-to countries and password.',
            'steps' => [
                'Review your data in "Store Info".',
                'Click "Request Change" to edit store data; Nawy reviews the change.',
                'Under "Countries you ship to", tick the extra countries you sell to and click "Save countries".',
                'Upload papers in "Documents" and update your password in "Change Password".',
            ],
            'tips' => [
                'Only the owner can edit store data.',
            ],
        ],
        'returns' => [
            'title' => 'Returns',
            'intro' => 'Customer return requests for your products and their progress.',
            'steps' => [
                'Filter by status, e.g. "Requested" for new returns.',
                'Open a return to read the reason and photos.',
                'Approve or reject it, then follow it until "Completed".',
            ],
            'tips' => [],
        ],
        'returns.show' => [
            'title' => 'Return details',
            'intro' => 'Review one return request and decide on it.',
            'steps' => [
                'Read the reason, the requested resolution ("Refund", "Exchange" or "Store Credit") and the photos.',
                'Click "Approve Return", or "Reject Return" and write a "Rejection Reason".',
                'After the item arrives, record the "Inspection Result".',
            ],
            'tips' => [
                'Rejected returns can turn into a dispute that Nawy decides.',
            ],
        ],
        'roles' => [
            'title' => 'Roles',
            'intro' => 'Permission sets you assign to your team members.',
            'steps' => [
                'Click "New Role".',
                'Enter the "Role Name" and tick the "Permissions".',
                'Click "Create Role", then assign it from "Team".',
            ],
            'tips' => [],
        ],
        'size-guides' => [
            'title' => 'Size Guides',
            'intro' => 'Size charts you can attach to your clothing and shoe listings.',
            'steps' => [
                'Create a new guide, or click "Start from abaya template".',
                'Edit or "Delete" existing guides from the list.',
                'Link a guide from the listing details page.',
            ],
            'tips' => [
                '"Used by listings" shows how many listings show each guide.',
            ],
        ],
        'size-guides.create' => [
            'title' => 'New size guide',
            'intro' => 'Build a size chart that customers see on your product page.',
            'steps' => [
                'Enter an "Internal name" and the titles in English and Arabic.',
                'Build the "Size table" with "Add size" and "Add column", or "Load abaya template".',
                'Write "How to measure" steps, one per line, and add a diagram if you have one.',
                'Click "Save size guide".',
            ],
            'tips' => [],
        ],
        'subscription' => [
            'title' => 'My Subscription',
            'intro' => 'Your monthly plan and its benefits.',
            'steps' => [
                'Check your "Current Plan" and listings used.',
                'Compare "Available Plans".',
                'Click "Subscribe Now" or "Upgrade to this plan".',
            ],
            'tips' => [],
        ],
        'support' => [
            'title' => 'Support',
            'intro' => 'Your support tickets with the Nawy team.',
            'steps' => [
                'Click "New Ticket" to ask for help.',
                'Open a ticket to read replies and answer.',
            ],
            'tips' => [],
        ],
        'support.tickets.create' => [
            'title' => 'Open New Support Ticket',
            'intro' => 'Send a question or problem to the Nawy support team.',
            'steps' => [
                'Write a short "Ticket Subject".',
                'Choose the "Category" and "Priority".',
                'Describe the problem in "Issue Description", then click "Open Ticket".',
            ],
            'tips' => [
                'Mention the order or listing number to get a faster answer.',
            ],
        ],
        'team' => [
            'title' => 'Team',
            'intro' => 'People who can sign in to your seller panel.',
            'steps' => [
                'Click "Invite Member".',
                'Enter "Full Name" and "Email", then choose a "Role".',
                'Use "Deactivate" or "Delete" to remove access.',
            ],
            'tips' => [
                'Only the owner can manage team members.',
            ],
        ],
        'tools' => [
            'title' => 'Weight Calculator',
            'intro' => 'Work out the billable weight and extra fee of a parcel before you ship.',
            'steps' => [
                'Enter the length, width and height in cm and the "Actual Weight (kg)".',
                'Choose the "Shipping Method".',
                'Click "Calculate" and read the "Effective Weight" and "Extra Fee for this Weight".',
            ],
            'tips' => [
                'The heavier of actual and volumetric weight is charged.',
            ],
        ],
        'wallet' => [
            'title' => 'Wallet',
            'intro' => 'Your wallet balance, used for fees, and your withdrawal requests.',
            'steps' => [
                'Check the "Available Balance".',
                'Click "Request Withdrawal", enter the "Amount" and bank details.',
                'Follow it under "Recent Withdrawal Requests".',
            ],
            'tips' => [
                'A "Wallet Frozen" banner means withdrawals are blocked; contact support.',
            ],
        ],
        'warehouses' => [
            'title' => 'My Warehouses',
            'intro' => 'Your own warehouses and your stock in Nawy (FBN) warehouses.',
            'steps' => [
                'Register a new warehouse with its city and address.',
                'Open a warehouse to see its stock and click ± on a row to adjust it.',
                'Click "New transfer" to move stock between warehouses.',
            ],
            'tips' => [
                'Platform (FBN) warehouses are read-only for you.',
            ],
        ],
        'warehouses.transfers' => [
            'title' => 'Transfers',
            'intro' => 'Stock you move between your warehouses or to a Nawy warehouse.',
            'steps' => [
                'Click "New transfer" to start one.',
                'Search by transfer number and follow the "Status".',
                'Open a transfer and click "Mark as Shipped" when it leaves.',
            ],
            'tips' => [],
        ],
        'warehouses.transfers.create' => [
            'title' => 'New Transfer',
            'intro' => 'Move stock from one warehouse to another.',
            'steps' => [
                'Choose "From Warehouse" and "To Warehouse".',
                'Set the "Expected arrival" date and any notes.',
                'Click "Add item", search the product and enter the quantity.',
                'Click "Create transfer".',
            ],
            'tips' => [
                'Sending to a Nawy (FBN) warehouse adds stock only after Nawy receives it.',
            ],
        ],
        'warranty-claims' => [
            'title' => 'Warranty Claims',
            'intro' => 'Customer claims under the warranty plans sold with your products.',
            'steps' => [
                'Filter by status, e.g. "Submitted" or "Under Review".',
                'Click "View" to read the issue and the message thread.',
                'Write your answer under "Respond to this claim" and click "Send Response".',
            ],
            'tips' => [],
        ],
        'warranty-purchases' => [
            'title' => 'Warranty Purchases',
            'intro' => 'Warranty plans customers bought with your products.',
            'steps' => [
                'Search by order number and click "Search".',
                'Check the "Plan", "Coverage" and status for each purchase.',
            ],
            'tips' => [],
        ],
    ],
    'marketer' => [
        '_default' => [
            'title' => 'Marketer Portal',
            'intro' => 'Your Nawy marketer workspace: accept campaigns, share links and track earnings.',
            'steps' => [
                'Use the side menu to move between sections.',
                'Check "Campaign Invitations" regularly and accept the ones you want to promote.',
                'Share your referral link or code; orders made with it are credited to you.',
                'Follow your earnings in "Commissions" and withdraw from "Wallet".',
            ],
            'tips' => [
                'Fields marked * are required; missing ones are highlighted when you save.',
                'Need help? Use "Technical Support".',
            ],
        ],
        'ad-packages' => [
            'title' => 'Ad Packages',
            'intro' => 'Buy a Nawy package to boost your visibility for a fixed number of days.',
            'steps' => [
                'Compare the packages by "Price", VAT, "Total" and "Duration".',
                'Click "Start Boosting" on the package you want.',
                'Choose the "Payment method": "Wallet" or "Bank transfer".',
                'For a bank transfer, upload the "Payment proof".',
                'Tick "I accept the contract terms" and click "Start Boosting".',
            ],
            'tips' => [
                'Bank transfers are activated after Nawy reviews the payment proof.',
            ],
        ],
        'campaigns' => [
            'title' => 'Campaigns',
            'intro' => 'The campaigns you accepted, with your referral link, code, conversions and commission.',
            'steps' => [
                'Open "Active Campaigns" to see the campaigns you are promoting now.',
                'Click "Copy" next to "Your referral link" or the code and share it.',
                'Watch "Conversions" and "Earned Commission" on each card.',
                'Click "Details and fee history" for the full earnings breakdown.',
                'See past ones in "Finished Campaigns".',
            ],
            'tips' => [
                'No active campaigns? Accept one from "Campaign Invitations" first.',
            ],
        ],
        'campaigns.peer-products' => [
            'title' => 'Influencer products',
            'intro' => 'Promote active products owned by other influencers and earn a commission on them.',
            'steps' => [
                'Type in "Search by product name" and click "Search".',
                'Check the "Owner", "Price" and "Stock" of each product.',
                'Click "Promote" on the product you want to promote.',
            ],
            'tips' => [
                'Products marked "Already promoted this month" cannot be promoted again until next month.',
            ],
        ],
        'campaigns.promoted-by-others' => [
            'title' => 'Promoted by others',
            'intro' => 'See which influencers are promoting your products and how many conversions they bring.',
            'steps' => [
                'Review the "Promoted by" column for each of your products.',
                'Compare "Conversions" to see which promoters perform best.',
            ],
            'tips' => [],
        ],
        'campaigns.show' => [
            'title' => 'Campaign details',
            'intro' => 'The terms of one campaign and exactly what you have earned from it.',
            'steps' => [
                'Check "Your terms" for the commission type and rate.',
                'Review "Your earnings on this campaign": sales count and commission earned.',
                'Compare the gross amount with the platform fee to see your net payout.',
                'Return to "Active Campaigns" to copy your link or code again.',
            ],
            'tips' => [
                'Commission is credited after each sale is approved, minus the platform fee.',
            ],
        ],
        'challenges' => [
            'title' => 'Challenges',
            'intro' => 'Sales challenges that reward you with bonuses as you reach higher tiers.',
            'steps' => [
                'Open a challenge to see its sections and reward tiers.',
                'Track your counted sales and how many more you need for the next tier.',
                'Check the "Estimated award" for your current tier.',
                'Review paid bonuses under "Your awards".',
            ],
            'tips' => [
                'Awards are credited to your wallet after the return window.',
            ],
        ],
        'classified-inquiries' => [
            'title' => 'Received Inquiries',
            'intro' => 'Messages from customers interested in your classified ads.',
            'steps' => [
                'Open an inquiry to read the customer name, phone and message.',
                'Click "Start Conversation" to reply inside Nawy.',
                'Click "Close" once the inquiry is handled.',
            ],
            'tips' => [],
        ],
        'classified-listings' => [
            'title' => 'Classifieds',
            'intro' => 'Manage your classified ads and see their views and inquiries.',
            'steps' => [
                'Click "Add Listing" to post a new ad, or "Add Wanted" on the wanted tab.',
                'Check "Views" and "Inquiries" for each ad.',
                'Use "Edit" to update an ad, or "Pause / Resume" to hide or show it.',
                'Click "Delete" to remove an ad permanently.',
            ],
            'tips' => [
                'New ads show as "Pending" until the Nawy team approves them.',
            ],
        ],
        'classified-listings.create' => [
            'title' => 'Add Listing',
            'intro' => 'Post a classified ad in four short steps.',
            'steps' => [
                '"1. Choose category" for your ad.',
                '"2. Details": fill in "Title (Arabic)", "Title (English)", "Description" and "Country".',
                '"3. Price and purpose": choose "For Sale" or "For Rent", enter the "Price", tick "Price Negotiable" if needed.',
                '"4. Images": upload clear photos, then click "Save".',
            ],
            'tips' => [
                'Some categories have a price fixed by the platform or an "Allowed range"; stay within it.',
                'Required fields are highlighted when missing.',
            ],
        ],
        'contract' => [
            'title' => 'Onboarding contract',
            'intro' => 'Your onboarding contract with Nawy, which you must accept to work on the platform.',
            'steps' => [
                'Read the contract text carefully.',
                'Click "Download Contract" to keep a copy.',
                'Click "Accept contract" and confirm.',
            ],
            'tips' => [],
        ],
        'contracts' => [
            'title' => 'My contracts',
            'intro' => 'All contracts that apply to you: onboarding, collaboration and exclusive.',
            'steps' => [
                'Filter by "Contract type", "Status" or dates, then click "Apply".',
                'Click "Open" to read the onboarding contract and see if it is accepted.',
                'Review "Collaboration contracts that apply" and the ones "Signed by sellers".',
                'Click "View" to open a signed collaboration contract.',
            ],
            'tips' => [],
        ],
        'conversations' => [
            'title' => 'Conversations',
            'intro' => 'Chat with customers and sellers about inquiries and campaigns.',
            'steps' => [
                'Select a conversation from the list.',
                'Type your message in "Type here..." and click "Send".',
            ],
            'tips' => [
                'New messages also appear in the notifications bell.',
            ],
        ],
        'coupon-participation' => [
            'title' => 'Voucher Share Invitations',
            'intro' => 'Coupons that target you and paid invitations to join coupon campaigns.',
            'steps' => [
                'Check "Coupons Targeting You" for the codes you can share now.',
                'Open an invitation and check the "Minimum fee", "Participants" and "Registration deadline".',
                'Choose "Wallet" or "Bank Transfer" (upload the transfer proof) and click "Submit Request".',
                'Follow the result under "My Requests".',
            ],
            'tips' => [
                'Paying by wallet needs a balance that covers the minimum fee.',
            ],
        ],
        'dashboard' => [
            'title' => 'Statistics',
            'intro' => 'A quick summary of your invitations, active campaigns, conversions and earnings.',
            'steps' => [
                'Review the cards: "Pending invitations", "Active campaigns", "Total conversions" and "Collected earnings".',
                'Answer pending invitations directly with "Accept" or "Reject" before they expire.',
                'Check the "Monthly Earnings (Last 12 months)" chart to see your trend.',
                'Click "View all" to open the full invitations list.',
            ],
            'tips' => [
                'If your account is under review, most actions unlock after activation (usually 24-48 hours).',
            ],
        ],
        'exclusive-contracts' => [
            'title' => 'Exclusive Contracts',
            'intro' => 'Your exclusive contracts for specific categories or listings.',
            'steps' => [
                'Check the "Category / Listing", "Starts" and "Ends" of each contract.',
                'Click a contract to see its details.',
                'Click "Download Contract" to keep a copy.',
            ],
            'tips' => [],
        ],
        'finance' => [
            'title' => 'Commissions',
            'intro' => 'Your commission rates and a statement of every commission you earned.',
            'steps' => [
                'Check "My commission rates" for the default rate and category exceptions.',
                'Review the statement: "Gross commission", "Platform commission fee" and "Net commission".',
                'Compare "Total collected commissions" with "Pending commissions".',
            ],
            'tips' => [
                'Only the net amount is added to your wallet.',
            ],
        ],
        'finance.wallet' => [
            'title' => 'Wallet',
            'intro' => 'Your available balance, withdrawal requests and transaction history.',
            'steps' => [
                'Check your "Available Balance" and the amount pending withdrawal.',
                'Under "Withdrawal Request", enter the "Amount", "Bank Name" and "IBAN Number".',
                'Click "Submit Withdrawal Request".',
                'Follow its status under "Recent Withdrawal Requests".',
            ],
            'tips' => [
                'A "Wallet Frozen" notice means withdrawals are paused; contact support.',
            ],
        ],
        'flash-sales' => [
            'title' => 'Flash Sales',
            'intro' => 'Invitations to join flash sales and the flash sales you are part of.',
            'steps' => [
                'Answer "Pending invitations" with "Accept" or "Decline".',
                'Check "Active Flash Sales" and their end time.',
                'Share your campaign referral links for the products in the sale.',
                'Review results in "Flash Sale History".',
            ],
            'tips' => [],
        ],
        'inventory' => [
            'title' => 'Inventory management',
            'intro' => 'Stock of your product listings stored in Nawy (FBN) warehouses.',
            'steps' => [
                'Check the totals: "Total Products", "Total Units", "Available to Sell" and "Low Stock".',
                'Filter by "All", "Low stock" or "Out of stock".',
                'Review "In Warehouse", "Reserved", "Inbound" and "Damaged" for each SKU.',
                'Click "View Listing" to open a product.',
            ],
            'tips' => [
                'FBN stock is held and managed by Nawy in its warehouses.',
                'You are alerted when stock reaches the "Alert Threshold".',
            ],
        ],
        'invitations' => [
            'title' => 'Campaign Invitations',
            'intro' => 'Campaign invitations from sellers, brands and Nawy.',
            'steps' => [
                'Read the "Commission type" and "Commission" of each invitation.',
                'Click "Accept" to join, or "Reject" to decline.',
                'After accepting, click "Copy" to take your referral link or code.',
            ],
            'tips' => [
                'Answer before the "Expires" date, otherwise the invitation may move to another marketer.',
            ],
        ],
        'listings' => [
            'title' => 'Product Listings',
            'intro' => 'Products you sell or promote on Nawy, with their price, sales and stock.',
            'steps' => [
                'Click "+ Add Listing", or "Request a new product" if it is not in the catalog.',
                'Filter by status: "Active", "Pending review", "Paused", "Rejected" or "Draft".',
                'Use "Pause" or "Activate" to hide or show a listing.',
                'Click "Badges" to add promo messages, or "View" for details.',
            ],
            'tips' => [
                'New listings appear to customers only after admin approval.',
            ],
        ],
        'listings.create' => [
            'title' => 'Add Product Listing',
            'intro' => 'Pick a catalog product, set your price and choose the FBN warehouse.',
            'steps' => [
                'Type the product name or SKU in "Product" and select it.',
                'Select the "Country", then the "FBN Warehouse".',
                'Enter the "Promotional Price" and, optionally, the "Compare Price".',
                'Choose the "Condition"; optionally set "Your SKU" and "Stock Alert Threshold".',
                'Click "Add Listing".',
            ],
            'tips' => [
                'Fields marked * are required and are highlighted when missing.',
                'Can\'t find your product? Click "Request it".',
            ],
        ],
        'listings.edit' => [
            'title' => 'Edit listing',
            'intro' => 'Update the price and details of one listing.',
            'steps' => [
                'Pause an active listing first; listings under review cannot be edited.',
                'Update the "Price", "Compare-at Price", "Product Condition" or "Condition Notes".',
                'Adjust "Your SKU" or the "Stock Alert Threshold" if needed.',
                'Click "Save Changes".',
            ],
            'tips' => [
                'The warehouse and fulfillment model cannot be changed after creation.',
            ],
        ],
        'listings.show' => [
            'title' => 'Listing details',
            'intro' => 'Everything about one listing: price, status, warehouse stock and stock history.',
            'steps' => [
                'Check the "Status"; a rejected listing shows the "Rejection Reason".',
                'Review "Warehouse Stock" and "Stock History".',
                'Use "Edit Listing", "Pause" or "Activate listing" from "Actions".',
                'After fixing a rejected listing, click "Resubmit for Review".',
            ],
            'tips' => [],
        ],
        'notifications' => [
            'title' => 'Notifications',
            'intro' => 'All alerts about your invitations, orders, payments and account.',
            'steps' => [
                'Click a notification to open the related page.',
                'Click "Mark all read" to clear the unread count.',
            ],
            'tips' => [],
        ],
        'offers' => [
            'title' => 'Offers market',
            'intro' => 'Products that sellers opened to marketers, with the commission you would earn.',
            'steps' => [
                'Search or filter by section, or tick "With free samples", then click "Apply".',
                'Compare the commission rate and what you earn per sale.',
                'Click "Details" to see the ad materials and buyer discount.',
                'Click "Claim offer", then use "My link & code" to share it.',
            ],
            'tips' => [
                'An offer pauses automatically when the seller\'s stock drops below the minimum.',
            ],
        ],
        'offers.classifieds' => [
            'title' => 'Classifieds to promote',
            'intro' => 'Classified ads you can promote now for a commission.',
            'steps' => [
                'Search or pick a section, then click "Apply".',
                'Check the estimated commission and the ad\'s inquiries and views.',
                'Click "Join" to start promoting, then open "My link & code".',
            ],
            'tips' => [
                'Ads marked "Invitation only" need an invitation from the seller.',
            ],
        ],
        'onboarding' => [
            'title' => 'Account setup',
            'intro' => 'Choose your account type and complete your profile to start working.',
            'steps' => [
                'In "Choose Account Type", pick your type and click "Next".',
                'In "Complete Your Profile", enter your specialty and a short bio.',
                'Choose your "Specialty Areas" or tick "I serve all cities".',
                'Upload your CV and certifications if requested, then click "Complete Your Profile".',
            ],
            'tips' => [
                'Your account is reviewed by the team before activation.',
            ],
        ],
        'orders' => [
            'title' => 'Orders',
            'intro' => 'Orders placed through your referrals and your own orders, with the commission on each.',
            'steps' => [
                'Switch between "My Orders via Referrals" and "My own orders".',
                'Use the tabs "My Sales" and "My Commissions" to change the view.',
                'Check the "Commission Status": "Collected" or "Pending".',
                'Click "View" to open an order.',
            ],
            'tips' => [
                'Orders are view-only here; the seller or Nawy handles shipping and changes.',
            ],
        ],
        'product-requests' => [
            'title' => 'Product Requests',
            'intro' => 'Products you asked Nawy to add to the catalog, and their review status.',
            'steps' => [
                'Click "Request a new product" to send a new request.',
                'Filter the list by status.',
                'Click "View" to see a request and any "Rejection reason".',
            ],
            'tips' => [
                'Once approved, the product appears in the catalog and you can add it as a listing.',
            ],
        ],
        'product-requests.create' => [
            'title' => 'Request a new product',
            'intro' => 'Ask Nawy to add a product that is missing from the catalog.',
            'steps' => [
                'Enter "Product name (English)" and "Product name (Arabic)".',
                'Select the "Category" and "Brand", or type the "Brand name (if not listed)".',
                'Add the "Barcode (GTIN)" and a "Description" of at least 30 characters.',
                'Upload up to 6 product images and click "Submit request".',
            ],
            'tips' => [
                'Fields marked * are required and are highlighted when missing.',
                'After an error, select the images again.',
            ],
        ],
        'profile' => [
            'title' => 'Profile',
            'intro' => 'Your public marketer profile, QR code and campaign contact details.',
            'steps' => [
                'Copy "Your Public Profile Link" or click "Download QR" to share it.',
                'Update your bio, specialty, "Profile Picture" and "Banner Image".',
                'As a broker, set your "Broker Specialization" category and city to receive customer requests.',
                'Click "Save Changes".',
            ],
            'tips' => [
                'Set the "Displayed Ad Price" and click "Save Price" if you sell ad placements.',
            ],
        ],
        'promote' => [
            'title' => 'Paid Promotion',
            'intro' => 'Book paid ad slots on Nawy to promote your profile or campaigns.',
            'steps' => [
                'Filter by slot (e.g. "Homepage") or pricing model.',
                'Compare the price and minimum budget of each slot.',
                'Click "Book" on the slot you want.',
            ],
            'tips' => [
                'Follow your bookings in "My Promotions".',
            ],
        ],
        'promote.bookings.index' => [
            'title' => 'My Promotions',
            'intro' => 'All your ad slot bookings and their status.',
            'steps' => [
                'Filter by status, e.g. "In review", "Awaiting payment" or "Live".',
                'Check the "Amount", "Payment" and "Creative Status" of each booking.',
                'Open a booking to "Pay Now", replace the creative or see its performance.',
            ],
            'tips' => [
                'A booking goes live only after review and payment.',
            ],
        ],
        'promote.show' => [
            'title' => 'Book Ad Slot',
            'intro' => 'Book an ad slot step by step and send it for review.',
            'steps' => [
                'Pick the "Dates" and set the "Budget" or "Units".',
                'Choose the "Ad destination": "My profile" or "One of my campaigns".',
                'Upload the creatives in the "Required dimensions" and enter "Title (EN)" and "Title (AR)".',
                'Check your "Wallet balance", tick "I agree to the ad terms" and click "Submit for Review".',
            ],
            'tips' => [
                'Payment is from your wallet only.',
            ],
        ],
        'reports' => [
            'title' => 'Reports',
            'intro' => 'Your conversions and earnings across all campaigns.',
            'steps' => [
                'Review the totals: conversions, campaigns, collected and pending earnings.',
                'Check "Performance by Campaign" to see your best campaigns.',
                'Compare gross, platform fee and net in "Earnings by campaign".',
                'Browse each sale in "Conversion History".',
            ],
            'tips' => [],
        ],
        'samples' => [
            'title' => 'Samples',
            'intro' => 'Product samples allocated to you from the campaigns you accepted.',
            'steps' => [
                'Find samples marked "Pending (need address)".',
                'Enter your address, "City", "Country" and "Phone number", then click "Save Address".',
                'When the sample arrives, click "Confirm Receipt of Sample".',
            ],
            'tips' => [
                'Samples are not shipped until you register your address.',
            ],
        ],
        'special-requests' => [
            'title' => 'Customer Requests',
            'intro' => 'Special customer requests that match your specialization as a broker.',
            'steps' => [
                'Set your category and city in "Profile" so requests can match you.',
                'Review the city and "Budget" of each request.',
                'Click "View", then "Start working" to take the request.',
            ],
            'tips' => [
                'If you have not set your specialization, no requests will appear.',
            ],
        ],
        'support' => [
            'title' => 'Technical Support',
            'intro' => 'Your support tickets with the Nawy team.',
            'steps' => [
                'Click "+ New Ticket" to open a ticket.',
                'Filter by status, e.g. "Awaiting Your Response".',
                'Click "View" to read replies and answer with "Send Reply".',
                'Click "Close Ticket" once your issue is solved.',
            ],
            'tips' => [],
        ],
        'support.create' => [
            'title' => 'New Ticket',
            'intro' => 'Open a support ticket so the Nawy team can help you.',
            'steps' => [
                'Write a short "Subject".',
                'Choose the "Category", e.g. "Order issue" or "Payout/Commissions".',
                'Set the "Priority" and describe the problem in "Details".',
                'Click "Open Ticket".',
            ],
            'tips' => [
                'Include the order or campaign number to get a faster answer.',
            ],
        ],
        'wanted-listings' => [
            'title' => 'Wanted',
            'intro' => 'Wanted ads describing items you are looking for.',
            'steps' => [
                'Click "Add Wanted" to post a new wanted ad.',
                'Choose the "Category" and "Country", and enter the titles and "Description".',
                'Set the "Min budget", "Max budget" and "Expires" date, then click "Save".',
                'Use "Cancel" on an ad you no longer need.',
            ],
            'tips' => [],
        ],
    ],
];
