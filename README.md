# Laundry Cafe POS and Inventory System

## Development Progress Documentation

**Last updated:** November 28, 2026  
**Development status:** In Progress  
**Current phase:** Phase 3.10.4 – ModifierService

---

## 1. Project Overview

The Laundry Cafe POS and Inventory System is a web-based management system designed for a business that offers both café products and laundry services.

The system aims to centralize sales transactions, inventory tracking, purchasing, employee account management, laundry operations, and financial records.

One of the main objectives of the system is to implement strict inventory management, where every completed sale deducts the actual materials and ingredients consumed based on configured product recipes, modifiers, and laundry service consumables.

## 2. Technology Stack

| Technology     | Purpose                                      |
| -------------- | -------------------------------------------- |
| Laravel        | Backend framework                            |
| PHP 8.2        | Server-side programming                      |
| MariaDB        | Database management                          |
| Laravel Breeze | Authentication                               |
| Blade          | Frontend templating                          |
| Tailwind CSS   | User interface styling                       |
| Alpine.js      | Interactive frontend components              |
| Brick Math     | Accurate monetary and inventory calculations |
| Git and GitHub | Version control                              |
| XAMPP          | Local development environment                |
| Composer       | PHP dependency management                    |
| Vite and NPM   | Frontend asset management                    |

## 3. System Development Roadmap

| Phase   | Module                               | Status      |
| ------- | ------------------------------------ | ----------- |
| Phase 1 | Database Design and Setup            | Completed   |
| Phase 2 | User Management                      | Completed   |
| Phase 3 | Inventory Management                 | In Progress |
| Phase 4 | Purchase Management                  | Pending     |
| Phase 5 | Point of Sale and Laundry Operations | Pending     |
| Phase 6 | Finance Management                   | Pending     |
| Phase 7 | Dashboard                            | Pending     |
| Phase 8 | System Integration and Testing       | Pending     |

---

# Phase 2 – User Management

**Status:** Completed  
**Progress:** 100% of planned module scope  
**Testing:** 13/13 tests passed

## 2.1 Module Overview

The User Management module handles employee accounts, authentication, authorization, account status, and role-based access control.

It ensures that users can only access features and perform operations appropriate to their assigned responsibilities.

## 2.2 User Roles

The system currently supports three roles. The original Administrator and Owner roles were merged into a single Owner role.

| Role    | Responsibilities                                          |
| ------- | --------------------------------------------------------- |
| Owner   | Full administrative access and business management        |
| Cashier | Processing sales and handling customer transactions       |
| Staff   | Managing laundry operations and updating service statuses |

## 2.3 Planned Access Permissions

| Module               | Owner | Cashier | Staff |
| -------------------- | ----- | ------- | ----- |
| Dashboard            | Yes   | Yes     | Yes   |
| User Management      | Yes   | No      | No    |
| Inventory Management | Yes   | No      | No    |
| Purchase Management  | Yes   | No      | No    |
| Point of Sale        | Yes   | Yes     | No    |
| Laundry Operations   | Yes   | Yes     | Yes   |
| Finance Management   | Yes   | No      | No    |

Permissions for modules that have not yet been implemented will be enforced during their respective development phases.

## 2.4 Implemented Features

- [x] User authentication using Laravel Breeze
- [x] Login and logout
- [x] Role-based access control
- [x] Active account middleware
- [x] Role authorization middleware
- [x] User listing
- [x] User searching and filtering
- [x] User pagination
- [x] Create employee accounts
- [x] Edit employee information
- [x] Assign user roles
- [x] Update employee passwords
- [x] Activate employee accounts
- [x] Deactivate employee accounts
- [x] Unique email validation
- [x] Password validation and hashing
- [x] Disable public account registration
- [x] Prevent unauthorized module access
- [x] Prevent removal of the last active Owner

## 2.5 Business Rules

1. Only the Owner can manage employee accounts.
2. Every employee must have a valid assigned role.
3. Inactive accounts cannot access protected system features.
4. Email addresses must be unique.
5. Passwords must be securely hashed.
6. Owners cannot deactivate their own accounts through User Management.
7. Owners cannot change their own roles through User Management.
8. The system must always maintain at least one active Owner.
9. Employee accounts are deactivated instead of permanently deleted to preserve transaction records.
10. Public registration is disabled because employee accounts are created by the Owner.

## 2.6 Database Tables

| Table | Purpose                                       |
| ----- | --------------------------------------------- |
| roles | Stores available user roles                   |
| users | Stores employee accounts and account statuses |

## 2.7 Main Implementation Files

### Models

- `app/Models/User.php`
- `app/Models/Role.php`

### Controllers

- `app/Http/Controllers/UserController.php`

### Middleware

- `app/Http/Middleware/RoleMiddleware.php`
- `app/Http/Middleware/ActiveAccountMiddleware.php`

### Form Requests

- `app/Http/Requests/StoreUserRequest.php`
- `app/Http/Requests/UpdateUserRequest.php`

### Views

- `resources/views/users/index.blade.php`
- `resources/views/users/create.blade.php`
- `resources/views/users/edit.blade.php`
- `resources/views/users/_form.blade.php`

### Seeders

- `database/seeders/RoleSeeder.php`
- `database/seeders/UserSeeder.php`

## 2.8 Testing Results

All 13 planned User Management tests passed.

The module is considered complete for the current development scope. Additional security and concurrency testing may be conducted during final system integration.

---

# Phase 3 – Inventory Management

**Status:** In Progress  
**Estimated implementation progress:** 80.56%  
**Confirmed testing-based progress:** 77.78%

## 3.1 Module Overview

The Inventory Management module is responsible for managing the ingredients, materials, packaging, and consumable supplies used by both the café and laundry operations.

Instead of manually deducting inventory whenever a product is sold, the system uses configured recipes and consumable requirements to calculate the actual materials consumed.

The inventory system is designed to be dynamic, allowing the Owner to configure new products, ingredients, measurement units, recipes, and modifiers without modifying the source code.

## 3.2 Development Progress

| Phase | Feature                                 | Status      |
| ----- | --------------------------------------- | ----------- |
| 3.1   | Inventory Category Management           | Completed   |
| 3.2   | Measurement Unit Management             | Completed   |
| 3.3   | Inventory Item Management               | Completed   |
| 3.4   | Unit Conversion Management              | Completed   |
| 3.5   | UnitConversionService                   | Completed   |
| 3.6   | InventoryService                        | Completed   |
| 3.7   | Stock Movement History                  | Completed   |
| 3.8   | Low Stock Monitoring                    | Completed   |
| 3.9   | Café Product and Recipe Management      | Completed   |
| 3.10  | Product Modifier Management             | In Progress |
| 3.11  | Laundry Service Consumables             | Pending     |
| 3.12  | Final Inventory Integration and Testing | Pending     |

Nine out of twelve major inventory development phases have been completed.

## 3.3 Inventory Category Management

**Status:** Completed

Organizes inventory items into categories for easier management, searching, filtering, and reporting.

Implemented features:

- [x] Create inventory categories
- [x] Edit inventory categories
- [x] View inventory categories
- [x] Search and paginate categories
- [x] Prevent duplicate category names
- [x] Display associated inventory item counts

Default categories:

- Coffee Ingredients
- Beverage Ingredients
- Food Ingredients
- Laundry Supplies
- Cafe Packaging
- Laundry Packaging
- Cleaning Supplies
- Other Supplies

The system uses a shared inventory structure for both café and laundry operations.

## 3.4 Measurement Unit Management

**Status:** Completed

Manages the measurement units used when purchasing, storing, and consuming inventory.

Implemented features:

- [x] Create measurement units
- [x] Edit unused measurement units
- [x] Search measurement units
- [x] Prevent duplicate unit names and abbreviations
- [x] Protect measurement units referenced by existing configurations or transactions

Supported default units include:

| Unit       | Abbreviation |
| ---------- | ------------ |
| Gram       | g            |
| Kilogram   | kg           |
| Milliliter | mL           |
| Liter      | L            |
| Piece      | pcs          |
| Pack       | pack         |
| Box        | box          |
| Bottle     | btl          |
| Sachet     | sachet       |
| Bag        | bag          |
| Roll       | roll         |
| Gallon     | gal          |

## 3.5 Inventory Item Management

**Status:** Completed

Manages the individual materials and ingredients used by the business.

Implemented features:

- [x] Create inventory items
- [x] Edit inventory item information
- [x] Assign inventory categories
- [x] Assign base measurement units
- [x] Configure reorder levels
- [x] Activate and deactivate inventory items
- [x] Search and filter inventory items
- [x] Display current stock balances
- [x] Display stock availability
- [x] Prevent unauthorized stock modifications

Business rules:

- New inventory items start with zero stock.
- Current stock cannot be directly edited through the inventory form.
- Inventory items with remaining stock cannot be deactivated.
- Referenced base measurement units cannot be changed freely.
- Stock quantities must be modified through controlled inventory transactions.

## 3.6 Unit Conversion Management

**Status:** Completed

Allows inventory items to be purchased or consumed using different measurement units while maintaining a consistent base unit.

Example:

| Inventory Item   | Source Unit | Base Unit | Conversion Factor |
| ---------------- | ----------- | --------- | ----------------: |
| Coffee Beans     | kg          | g         |              1000 |
| Detergent Powder | bag         | g         |              5000 |

Implemented features:

- [x] Create item-specific unit conversions
- [x] Edit unused conversion factors
- [x] Automatically determine the destination base unit
- [x] Preview converted quantities
- [x] Prevent duplicate conversions
- [x] Reject invalid conversion factors
- [x] Protect conversion factors referenced by existing configurations or transactions

Packaging conversion factors must be confirmed with the actual business before production deployment.

## 3.7 UnitConversionService

**Status:** Completed  
**Testing:** 15/15 tests passed

File:

`app/Services/UnitConversionService.php`

Responsibilities:

- Convert quantities into the inventory item's base measurement unit.
- Validate positive quantities.
- Validate conversion factors.
- Reject unsupported conversions.
- Reject inactive inventory items.
- Maintain accurate decimal precision.
- Return conversion details for other services.

Example:

    2 kg of Coffee Beans × 1000 = 2000 g

This service performs calculations only and does not modify inventory balances.

## 3.8 InventoryService

**Status:** Completed  
**Testing:** 16/16 tests passed

File:

`app/Services/InventoryService.php`

Responsibilities:

- Process inventory stock-in.
- Process inventory stock-out.
- Check stock availability.
- Prevent negative inventory balances.
- Validate transaction sources.
- Prevent duplicate stock movements.
- Automatically create stock movement records.
- Maintain transaction consistency through database transactions and row locking.

Implemented methods:

| Method               | Purpose                      |
| -------------------- | ---------------------------- |
| stockIn()            | Increase inventory stock     |
| stockOut()           | Decrease inventory stock     |
| hasSufficientStock() | Check inventory availability |

Inventory quantities are handled using precise decimal calculations instead of ordinary floating-point arithmetic.

Purchase reversals, refunds, manual adjustments, and spoilage handling are not yet implemented.

## 3.9 Stock Movement History

**Status:** Completed for current scope

Provides a transaction history of inventory changes.

Implemented features:

- [x] View stock movement records
- [x] Identify incoming and outgoing stock
- [x] Display movement quantities
- [x] Display movement reasons
- [x] Display responsible users
- [x] Display related transaction references
- [x] Search stock movement records
- [x] Filter by inventory category
- [x] Filter by movement type
- [x] Filter by movement reason
- [x] Filter by date range
- [x] Paginated transaction history

The database supports movement reasons such as purchases, sales, laundry consumption, cancellations, refunds, and purchase reversals.

However, not all movement reasons have corresponding implemented transaction workflows yet.

## 3.10 Low Stock Monitoring

**Status:** Completed

Automatically identifies inventory items that need replenishment based on their configured reorder levels.

| Stock Status     | Condition                                               |
| ---------------- | ------------------------------------------------------- |
| Out of Stock     | Current stock equals zero                               |
| Low Stock        | Current stock is positive and at or below reorder level |
| Sufficient Stock | Current stock is above reorder level                    |

Implemented features:

- [x] Display out-of-stock items
- [x] Display low-stock items
- [x] Display sufficient-stock items
- [x] Display inventory status summary
- [x] Filter inventory by stock status
- [x] Filter inventory by category
- [x] Prioritize critical inventory items
- [x] Exclude inactive inventory items from monitoring

## 3.11 Café Product and Recipe Management

**Roadmap phase:** 3.9  
**Status:** Completed

Allows the Owner to configure café products, selling prices, and the ingredients required to prepare each product.

### Menu Item Management

- [x] Create menu items
- [x] Edit menu information
- [x] Configure menu categories
- [x] Activate and deactivate menu items
- [x] Search and filter menu items

### Sellable Product Management

- [x] Create sellable café products
- [x] Configure product variants
- [x] Configure selling prices
- [x] Activate and deactivate products
- [x] Associate products with menu items
- [x] Display recipe configuration status

Example:

| Menu Item      | Sellable Product | Price |
| -------------- | ---------------- | ----: |
| Iced Americano | Regular          |   ₱80 |
| Iced Americano | Large            |  ₱100 |
| Iced Latte     | Regular          |  ₱100 |
| Iced Latte     | Large            |  ₱130 |

### Recipe Management

- [x] Create product recipes
- [x] Edit recipe information
- [x] Activate and deactivate recipes
- [x] Maintain one active recipe per product
- [x] Prevent activation of empty recipes
- [x] Validate ingredient configurations

### Recipe Ingredient Management

- [x] Add recipe ingredients
- [x] Configure required ingredient quantities
- [x] Configure measurement units
- [x] Edit ingredient requirements
- [x] Remove ingredient configurations
- [x] Prevent duplicate ingredients
- [x] Validate supported unit conversions
- [x] Protect active recipes from direct ingredient modification

### RecipeService

**Testing:** 18/18 tests passed

File:

`app/Services/RecipeService.php`

Responsibilities:

- Calculate ingredient consumption per product.
- Calculate consumption based on ordered quantities.
- Convert ingredient quantities into base units.
- Aggregate requirements across multiple products.
- Check inventory availability.
- Reject orders with insufficient inventory.

Example:

| Ingredient   | Per Serving | Five Servings |
| ------------ | ----------: | ------------: |
| Coffee Beans |        20 g |         100 g |
| Plastic Cups |       1 pcs |         5 pcs |

### Recipe Integration Testing

**Testing:** 29/29 tests passed

Test file:

`tests/recipe_integration_check.php`

The integration test successfully verified:

- Recipe consumption calculation
- Inventory availability validation
- Temporary order creation
- Temporary payment verification
- Automatic stock deduction through InventoryService
- Stock movement creation
- Duplicate deduction prevention
- Insufficient stock rejection
- Protection of unrelated inventory balances
- Database transaction rollback

The integration test uses temporary transactions and restores the original database state after execution.

The production POS checkout workflow has not yet been implemented.

---

# Phase 3.10 – Product Modifier Management

**Status:** In Progress  
**Estimated implementation progress:** 66.67%  
**Confirmed completion:** 33.33%

Product modifiers allow customers to customize café products through additional options such as extra espresso shots, syrups, ice, and toppings.

Modifiers may increase the selling price and require additional inventory consumption.

## Modifier Development Roadmap

| Phase  | Feature                         | Status                              |
| ------ | ------------------------------- | ----------------------------------- |
| 3.10.1 | Modifier Group Management       | Completed                           |
| 3.10.2 | Modifier Option Management      | Completed                           |
| 3.10.3 | Modifier Ingredient Management  | Code Provided – Testing Unconfirmed |
| 3.10.4 | ModifierService                 | Code Provided – Testing Pending     |
| 3.10.5 | Recipe and Modifier Integration | Pending                             |
| 3.10.6 | Modifier Integration Testing    | Pending                             |

## 3.10.1 Modifier Group Management

**Testing:** 18/18 tests passed

Implemented features:

- [x] Create modifier groups
- [x] Edit modifier groups
- [x] Assign groups to café products
- [x] Configure required and optional groups
- [x] Search and filter modifier groups
- [x] Prevent duplicate groups within a product
- [x] Delete empty modifier groups
- [x] Protect groups containing modifier options

Example groups:

- Extra Shots
- Add-ons
- Milk Options
- Extra Toppings

## 3.10.2 Modifier Option Management

**Testing:** 22/22 tests passed

Implemented features:

- [x] Create modifier options
- [x] Edit modifier options
- [x] Configure additional selling prices
- [x] Support free customization options
- [x] Prevent negative prices
- [x] Prevent duplicate options within a group
- [x] Protect historical option names
- [x] Delete unused modifier options
- [x] Protect options containing ingredients
- [x] Protect options referenced by sales transactions

Example:

| Modifier Group | Option        | Additional Price |
| -------------- | ------------- | ---------------: |
| Extra Shots    | Single Shot   |              ₱25 |
| Extra Shots    | Double Shot   |              ₱45 |
| Add-ons        | Vanilla Syrup |              ₱15 |
| Add-ons        | Extra Ice     |               ₱0 |

## 3.10.3 Modifier Ingredient Management

**Status:** Code Provided – Testing Confirmation Pending

Features provided:

- [x] Add ingredients to modifier options
- [x] Configure additional ingredient quantities
- [x] Configure measurement units
- [x] Preview unit conversions
- [x] Edit ingredient requirements
- [x] Remove ingredient configurations
- [x] Prevent duplicate ingredients
- [x] Validate ingredient availability and conversions
- [x] Protect parent-child relationships
- [ ] Confirm all 28 planned tests

Example:

| Modifier Option | Ingredient   | Additional Consumption |
| --------------- | ------------ | ---------------------: |
| Single Shot     | Coffee Beans |                   10 g |
| Double Shot     | Coffee Beans |                   20 g |

## 3.10.4 ModifierService

**Status:** Current Development Phase

File:

`app/Services/ModifierService.php`

Responsibilities:

- Validate selected modifier options.
- Verify that modifiers belong to the ordered product.
- Validate required modifier groups.
- Validate modifier quantities.
- Prevent duplicate selections.
- Calculate additional selling prices.
- Calculate additional ingredient consumption.
- Convert modifier ingredients into base measurement units.

Proposed selection rules:

- Each product unit may select one option per modifier group.
- Required groups must have a selection for every product unit.
- Optional groups may be skipped.
- Modifier quantities cannot exceed the ordered product quantity.
- Options without additional ingredients are allowed.

These rules should be confirmed with the business before final deployment.

### Current Testing Example

Product: Iced Americano – Regular

Base selling price: ₱80

Order quantity: 5

Selected modifiers:

| Modifier    | Quantity | Additional Price |
| ----------- | -------: | ---------------: |
| Single Shot |        3 |              ₱75 |
| Double Shot |        2 |              ₱90 |

Expected pricing:

| Description               | Amount |
| ------------------------- | -----: |
| Base product price        |   ₱400 |
| Additional modifier price |   ₱165 |
| Total selling price       |   ₱565 |

Expected inventory requirements after future recipe and modifier aggregation:

| Ingredient | Base Recipe
