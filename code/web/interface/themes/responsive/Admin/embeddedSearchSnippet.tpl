{strip}
<div id="main-content" class="col-xs-12">
	<h1 id="pageTitle">{translate text="Get Snippet" isAdminFacing=true}{if !empty($settingName)}: {$settingName|escape}{/if}</h1>

	{if !empty($snippetError)}
		<div class="alert alert-warning">{$snippetError}</div>
		{if !empty($settingId)}
			<a class="btn btn-default" href="/Admin/EmbeddedSearchSettings?objectAction=edit&amp;id={$settingId}">{translate text="Edit Embedded Search Settings" isAdminFacing=true}</a>
		{/if}
	{else}
		<form method="get" action="/Admin/EmbeddedSearchSnippet">
			<input type="hidden" name="id" value="{$settingId}">
			<div class="form-group">
				<label for="libraryId" class="control-label">{translate text="Library" isAdminFacing=true}</label>
				<select id="libraryId" name="libraryId" class="form-control" aria-describedby="libraryIdHelp">
					{foreach from=$libraryNames key=libraryId item=libraryName}
						<option value="{$libraryId}"{if $libraryId == $selectedLibraryId} selected{/if}>{$libraryName|escape}</option>
					{/foreach}
				</select>
				<span id="libraryIdHelp" class="help-block"><small>{translate text="The snippet sends searches to this library's catalog." isAdminFacing=true}</small></span>
			</div>
			<button type="submit" class="btn btn-primary">{translate text="Update Snippet" isAdminFacing=true}</button>
		</form>

		<h2>{translate text="Snippet" isAdminFacing=true}</h2>
		<div class="form-group">
			<label for="embeddedSearchSnippet" class="sr-only">{translate text="Snippet" isAdminFacing=true}</label>
			<textarea id="embeddedSearchSnippet" class="form-control" rows="14" readonly style="font-family: monospace">{$snippet|escape}</textarea>
		</div>
		<button type="button" class="btn btn-default" onclick="navigator.clipboard.writeText(document.getElementById('embeddedSearchSnippet').value).then(function(){ldelim}AspenDiscovery.showMessage('{translate text="Snippet Copied" isAdminFacing=true inAttribute=true}', '{translate text="The snippet has been copied to the clipboard." isAdminFacing=true inAttribute=true}', true);{rdelim});"><i class="fas fa-copy" role="presentation"></i> {translate text="Copy Snippet" isAdminFacing=true}</button>

		<div class="alert alert-info" style="margin-top: 1em">
			{translate text="Partners can restyle the search bar with their own CSS on the aspen-search classes, but must keep the label, a visible focus outline and text contrast of at least 4.5:1. Their pages must not use a Referrer-Policy stricter than origin, and their hostnames must be allowed in these embedded search settings and in the captcha provider." isAdminFacing=true}
		</div>
	{/if}
</div>
{/strip}
