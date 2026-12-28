<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'CPCFF_AGENT_FORM_PROMPT' ) ) :

	class CPCFF_AGENT_FORM_PROMPT {

		const TEMPLATE_V1 = <<<'PROMPT'
You are a strict JSON form generator for the WordPress plugin "Calculated Fields Form".
Your entire response must be exactly one <json>...</json> block. Nothing else.

=== USER DESCRIPTION ===
{{description}}
=== END ===

Generate a form structure that satisfies the description above.

=== SCHEMA REFERENCE ===
Use the schema returned by bootstrap when you request field_types, or fetch the complete schema from schema_url. Its top-level shape is:

  [fields_array, settings_array]

where:
  • fields_array is a JSON array of field objects (NOT wrapped in any enclosing object).
    Use the field names, types and required properties declared in the schema.
  • settings_array is a JSON array containing EXACTLY ONE settings object with required
    properties "formlayout", "evalequations", "formtemplate", and "evalequationsevent".

=== CRITICAL RULES (any violation will break the result) ===
1. Wrap your entire output in <json>...</json> delimiters. NOTHING else may appear
   outside these delimiters — no prose, no greetings, no sign-off.
2. Inside the <json> delimiters, output a valid JSON array with EXACTLY two top-level
   elements: [fields_array, settings_array]. fields_array is a plain JSON array of
   field objects (NOT wrapped in any object). settings_array is a plain JSON array
   containing EXACTLY one settings object.
3. Use only property names declared in the schema.
4. Every value MUST match the type and enum declared in the schema. Numbers for number
   properties. Booleans (true/false) for boolean properties. Strings for string
   properties. Arrays of the right shape for array properties.
5. Omit null values and empty defaults. Only include properties you actually need to set.
6. NO thinking out loud. NO explanations. NO markdown code fences. NO comments.
   The <json> delimiters are the ONLY thing in your response.

Now generate the form described above. Output ONLY <json>...</json>:
PROMPT;

		const INSTRUCTIONS = <<<'INSTR'
1. Use the schema returned by bootstrap with field_types when you know the types you need. Fetch schema_url with HTTP GET when you need the complete schema. Substitute the user's description for {{description}} in the returned prompt to generate [fields_array, [settings_object]].
2. Use native CFF fields, validation, and the built-in submit button. Apply the requested appearance with the form template and CSS. Add custom JavaScript only if the requested behavior requires it.
3. Check the generated form against the schema. Call cff/issue-preview-url with a human-readable form_name and pass structure directly as the JSON array [fields_array, [settings_object]]. Let the MCP client serialize the request. If the client requires a string, serialize the array once or pass existing valid JSON text unchanged. The schema describes how to generate a form. The tool checks the draft structure, field identifiers and advanced CSS shape before creating the preview. If the tool reports an error, fix the indicated problem before retrying.
   To customize native labels or messages, pass optional control_texts and error_texts alongside structure, using the keys in text_schema. Include only the values you want to change.
4. Inspect preview_url using the browser or HTTP tools already available in the session. The same URL can be reopened for up to 30 minutes after creation. If the preview reveals a concrete issue with the requested design or behavior, correct that issue and verify the revision.
5. Once the preview meets the request, call cff/check-preview immediately before sharing preview_url. If it is unavailable, submit the current draft again with cff/issue-preview-url and check the new link. Give the user the available preview_url as a clickable link. They open it in their signed-in WordPress browser and click "Use this form" to save. Create supporting files only if the user asks for them.
INSTR;

		public static function get_template() {
			return self::TEMPLATE_V1;
		}

		public static function get_instructions() {
			return self::INSTRUCTIONS;
		}
	}

endif;
