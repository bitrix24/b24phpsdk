# REST v3 string filter patterns

The proposed target is the next 3.x minor release (3.9.0) on `v3-dev`.

## Contract

The [CRM list documentation](https://apidocs.bitrix24.com/api-reference/crm/rest-v3/items/crm-entity-list-rest-v3.html) permits `like` on `address.city` for leads. The REST 26.1600.0 validator requires a nonempty string with paired trailing escape characters. CRM 26.2700.0 enables the operator for lead addresses. These are reference module versions. The cloud portal did not expose its installed module versions.

## Implementation

- Add tests in `tests/Unit/Filters/Types/StringFieldConditionBuilderTest.php` for literal patterns, escaped wildcards, chaining, groups and invalid input.
- Implement `StringFieldConditionBuilder::like(string $pattern)` using the existing `addCondition()` method. Reject invalid syntax before changing the filter. Leave field eligibility and length limits to the server.
- Document the operator in `AbstractFilterBuilder`, include the REST v3 lead example in `src/Filters/docs/README.md` and update `CHANGELOG.md`. Existing raw conditions and legacy REST services keep their current behavior.

## Verification

The 12 new cases failed before the implementation and passed afterwards. Running the README example against a local HTTP fixture verified the v3 endpoint, the exact JSON body and the two returned IDs. A simulated invalid-filter response for `title` raised the SDK exception after one POST.

The test portal uses simple CRM with leads disabled. Both a query limited to an ID and queries with `like` returned HTTP 403 (`BITRIX_REST_V3_EXCEPTION_ACCESSDENIEDEXCEPTION`). No records were created. The OpenAPI command produced an index with no inline paths, so the checked-in schema was preserved.

For live acceptance, use a portal with leads enabled and a restricted CRM user. Limit the list to five test IDs, select only `id` and pass `["address.city", "like", "Бор%"]`. Check the exact IDs for Бор and Борисоглебск. Exclude Сосновый Бор, an empty address and an inaccessible lead in Бор. Verify that a rejected `title` condition surfaces the REST error without a second, unfiltered request.
