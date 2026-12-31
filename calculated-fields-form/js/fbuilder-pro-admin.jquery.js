	$.fbuilder[ 'typeList' ] = [];
	$.fbuilder[ 'categoryList' ] = [];
	$.fbuilder[ 'controls' ] = {};
	$.fbuilder[ 'deletedFields' ] = {};

	window.addEventListener('beforeunload', function (e) {
		// Check if there are unsaved changes
		if ( $.fbuilder[ 'formWasModified' ] ) {
			const confirmationMessage = 'Changes you made may not be saved.';
			e.returnValue = confirmationMessage;
			return confirmationMessage;
		}
	});

	$.fbuilder[ 'formWasModified' ] = false;
	$.fbuilder[ 'displayedDuplicateContainerMessage' ] = false;
	$.fbuilder[ 'duplicateContainerMessage' ] = 'Note: If the container field being duplicated includes calculated fields or fields with dependency rules, the equations and dependencies rules in the new fields are exactly the same equations and dependency rules than in the original fields.';

	$.fbuilder['isNumeric'] = function(n){return !isNaN(parseFloat(n)) && isFinite(n);};

	// Price verification settings helpers.
	function updateRequestCostFields(fields) {
		const select = $('#request_cost');
		const saved = select.attr('def');
		const selected = select.val() ?? saved;
		const types = ['fnumber', 'fnumberds', 'fcurrency', 'fcurrencyds', 'fcalculated', 'fslider', 'fradio', 'fradiods', 'fdropdown', 'fdropdownds', 'ftext', 'ftextds', 'fhidden', 'fhiddends'];
		const options = document.createDocumentFragment();
		for (const field of fields) {
			const type = String(field.ftype).toLowerCase();
			if (field.exclude || field.ftype === 'femail' || field.ftype === 'femailds' || $.fbuilder.inRepeater(field.name)) continue;
			if (types.indexOf(type) !== -1 || field.name === saved) {
				const label = field.name + '(' + cff_sanitize(field.title, true) + ')';
				options.appendChild(new Option(label, field.name, false, field.name === selected));
			}
		}
		select.empty().append(options).trigger('change');
	}

	$.fbuilder.priceValidationEligible = function(item, cost) {
		const type = String(item.ftype || '').toLowerCase();
		const types = ['fnumber','fnumberds','fcurrency','fcurrencyds','fcalculated','fslider','fradio','fradiods','fdropdown','fdropdownds','ftext','ftextds','fhidden','fhiddends','fcheck','fcheckds'];
		return types.indexOf(type) !== -1 && !item.exclude && item.name !== cost &&
			!(type === 'fslider' && item.range) &&
			!(typeof $.fbuilder.inRepeater === 'function' && $.fbuilder.inRepeater(item.name));
	};
	$.fbuilder.updatePriceValidationSettings = function(fields, selected) {
		const select = $('#request_cost_sum');
		if (!select.length) return;
		const mode = $('[name="check_request_cost"]:checked').val()*1;
		const cost = $('#request_cost').val();
		const warnings = [];
		const check_sum_selected_fields = selected || select.val() || [];
		const server_side_equation_fields = ($('#request_cost_equation').val() || '').toLowerCase().match(/fieldname\d+/g) || [];
		// Validation dependencies do not become checksum contributors.
		const validation_fields = new Set(mode === 1 ? check_sum_selected_fields : (mode === 2 ? server_side_equation_fields : []));
		const pending = Array.from(validation_fields);
		const fields_by_name = new Map(fields.map(field => [field.name, field]));
		for (let i = 0; i < pending.length; i++) {
			const field = fields_by_name.get(pending[i]);
			if (!field || !$.fbuilder.priceValidationEligible(field, cost)) continue;
			for (const property of ['min', 'max']) {
				if (typeof field[property] !== 'string') continue;
				const reference = field[property].trim().toLowerCase();
				if (/^fieldname\d+$/.test(reference) && fields_by_name.has(reference) && !validation_fields.has(reference)) {
					validation_fields.add(reference);
					pending.push(reference);
				}
			}
		}

		select.empty();
		for (const field of fields) {
			if (!$.fbuilder.priceValidationEligible(field, cost)) continue;
			const check_sum_fields_chosen = check_sum_selected_fields.indexOf(field.name) !== -1;
			$('<option/>').val(field.name).text(field.name+' ('+cff_sanitize(field.title || '', true)+')').prop('selected', check_sum_fields_chosen).appendTo(select);
			const type = String(field.ftype).toLowerCase();
			const staticHidden = type === 'fhidden' &&
				(typeof field.predefined === 'number' || typeof field.predefined === 'string') &&
				/^[+-]?(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?$/i.test(String(field.predefined).trim()) &&
				Number.isFinite(Number(field.predefined));
			const browserSourced = type === 'fcalculated' || /ds$/.test(type) ||
				(type === 'fhidden' && !staticHidden) ||
				(!!field.readonly && ['fnumber','fcurrency','ftext','fslider'].indexOf(type) !== -1);
			if (
				validation_fields.has(field.name)
				&& browserSourced
			) warnings.push(field.name);
		}
		select.trigger('change.select2');
		$('#request_cost_validation_warning .cff-price-validation-fields').text(warnings.join(', '));
		$('#request_cost_validation_warning').toggle(mode && warnings.length > 0);

	};
	// End price verification settings helpers.

	$.fbuilder[ 'intializeDeletedFields' ] = function(){
		for(let i in $.fbuilder[ 'deletedFields' ] ) {
			$.fbuilder['deletedFields'][i] = 0;
		}
	};

	$.fbuilder[ 'checkDeletedFields' ] = function( v ){
		let result = '', separator = '';
		for(let i in $.fbuilder[ 'deletedFields' ] ) {
			if( (new RegExp('\\b'+i+'\\b', 'i')).test(v) ) {
				$.fbuilder['deletedFields'][i]++;
				result += separator+i;
				separator = ' | ';
			}
		}
		return result != '' ? ' [' + result + ']' : '';
	};

	$.fbuilder[ 'purgeDeletedFields' ] = function(){
		for(let i in $.fbuilder[ 'deletedFields' ] ) {
			if( ! $.fbuilder['deletedFields'][i] ) delete $.fbuilder['deletedFields'][i];
		}
	};

	$.fbuilder[ 'delete_form_preview_window' ] = function( e ){
		$.fbuilder['formWasModified'] = false; // Form changes where saved.
		if('cff_form_preview_window' in window) {
			cff_form_preview_window.close();
			delete cff_form_preview_window;
		}
	};

    $.fbuilder['printFields'] = function(){
		let s = '<span class="separator">|</span>',
			h = '<style>'+
			'body::-webkit-scrollbar{width:10px;height:7px;background:transparent;}'+
			'body::-webkit-scrollbar-thumb{background:#D0D5DD;-webkit-border-radius:35px;-webkit-box-shadow:none;}'+
			'body::-webkit-scrollbar-corner{background:transparent;}'+
			'*{font-family:sans-serif;font-size:14px;}'+
			'[type="search"]{border:1px solid #333;padding:5px 15px;border-radius:50px;width:100%;min-height:32px;line-height:32px;}'+
			'.cff-field-information{padding:5px 10px;}'+
			'a{text-decoration:none;}'+
			'.cff-field-information:nth-child(odd){background:#efefef;}'+
			'.field-information{display:flex;}'+
			'.field-type{font-weight:600;white-space:nowrap;}'+
			'.field-excluded{white-space:nowrap;}'+
			'.field-label{flex-grow:1;padding-left:10px;}'+
			'.separator{padding-left:5px;padding-right:5px;font-weight:normal;color:#666;}'+
			'.field-label .separator{margin-left:-10px;}'+
			'.developer-note:not(:empty){font-style:italic;margin-top:5px;display:block;font-size:90%;clear:both;color:#555;}'+
			'.developer-note:not(:empty)::before{content:\'Developer note: \';font-weight:600;}'+
			'</style>'+
			'<div><input type="search" name="cff-field-filter" placeholder="Type field name or label" /></div><hr />'+
			'<div class="cff-field-information header"><div class="field-information" style="font-weight:600;"><span class="field-name">Field name</span><span class="field-type">'+s+'Control type</span><span class="field-label">'+s+'Title</span><span class="field-excluded">'+s+'Exclude from submission</span></div></div><hr />'+
			'<div class="cff-field-information-list">',
			w, o = {};

        $.each(window.cff_form.fBuild.getItems(), function(i, item){
			let l = '', n = '', c = '', t = '';
			t = document.querySelector('.fields.'+item.name).getAttribute('title').split( /\s\-\s(.*)/,2);
			n = t[0]; c = 1 in t ? t[1] : '';
			l = ( 'title' in item ) ? String( item.title ).trim() : '';
			l = ( '' == l && 'shortlabel' in item ) ? String( item.shortlabel ).trim() : l;

			o[item.name] =
			'<div class="cff-field-information">'+
				'<div class="field-information">'+
					'<span class="field-name"><a href="javascript:if(\'cpcff_snapToPosition\' in window.opener){window.opener.cpcff_snapToPosition();}else{window.opener.document.getElementById(\'metabox_form_structure\').scrollIntoView({block:\'center\'});}var e=window.opener.document.getElementsByClassName(\'' + item.name +'\')[0];if(e){while(e.closest(\'.collapsed\')) e.closest(\'.collapsed\').classList.remove(\'collapsed\');e.scrollIntoView({block:\'nearest\'});e.click();}">'+n+'</a></span>'+
					'<span class="field-type">'+('' != c ? s+cff_esc_attr(c) : '')+'</span>'+
					'<span class="field-label">'+('' != l ? s+cff_esc_attr(l) : '')+'</span>'+
					'<span class="field-excluded">'+('exclude' in item && item.exclude ? s+'X' : '' )+'</span>'+
				'</div>'+
				'<div class="field-note">'+
					('_developerNotes' in item && ! /^\s*$/.test(item._developerNotes) ? '<span class="developer-note">'+cff_esc_attr(item._developerNotes)+'</span>' : '')+
				'</div>'+
			'</div>';
        });

		$('#fieldlist [class*="fieldname"]').each(function(){
			h += o[this.className.match(/fieldname\d+/)[0]];
		});
		h += '</div>';

        w = window.open("","cff-fieldlist-popup", "width=500,height=400,scrollbars=1,resizable=1,toolbar=0,titlebar=0,menubar=0");
        w.document.title = 'Fields List';
        w.document.body.innerHTML = h;
		try {
			let f = w.document.getElementsByName('cff-field-filter')[0];
			f.addEventListener('input', function(evt){
				let v = String( evt.currentTarget.value ).toLowerCase();
				if ( v.length == 0 ) {
					$( '.cff-field-information-list .cff-field-information', w.document ).show();
				} else {
					$( '.cff-field-information-list .cff-field-information', w.document ).hide();
					$( '.cff-field-information-list .cff-field-information', w.document ).each(function(){
						let e = $(this);
						if(e.text().toLowerCase().indexOf(v) != -1) e.show();
					});
				}
			});
			w.scrollTo(0,0);
            w.focus();
			f.focus();
		} catch ( err ) {}
    };

	$.fbuilder[ 'htmlEncode' ] = window[ 'cff_esc_attr' ] = function(value)
	{
		value = $('<div/>').text(value).html();
		value = value.replace(/&/g, '&amp;')
					 .replace(/"/g, "&quot;")
					 .replace(/&amp;lt;/g, '&lt;')
					 .replace(/&amp;gt;/g, '&gt;');
		value = value.replace(/&amp;/g, '&');
		return value;
	};

    $.fbuilder['sanitize'] = window['cff_sanitize'] = function(value, controls)
	{
        if(typeof value == 'string') {
			if(typeof controls != 'undefined' && controls) value = value.replace(/<\/?(textarea|input|button|checkbox|radio|select|option)[^>]*>/gi, '');

			if ('DOMPurify' in window) {
				let forbid_tags = ['style', 'script', 'link'];
				if (typeof controls != 'undefined' && controls) {
					forbid_tags = forbid_tags.concat(['textarea', 'input', 'button', 'checkbox', 'radio', 'select', 'option']);
				}
				value = DOMPurify.sanitize(value, {FORBID_TAGS: forbid_tags, FORBID_ATTR: ['style']});
			} else if ('DOMParser' in window) {
				const parser = new DOMParser();
				const doc = parser.parseFromString(value, 'text/html');

				// Remove all script, style, and link tags.
				const tags = doc.querySelectorAll('script,style,link');
				tags.forEach(tag => tag.remove());

				// Remove all form controls.
				if (typeof controls != 'undefined' && controls) {
					const ctr_tags = doc.querySelectorAll('textarea,input,button,checkbox,radio,select,option');
					ctr_tags.forEach(tag => tag.remove());
				}

				// Remove all event handlers and inline style attributes.
				const elements = doc.querySelectorAll('*');
				elements.forEach(element => {
					for (const attr of element.getAttributeNames()) {
						if (attr.startsWith('on')) {
							element.removeAttribute(attr);
						}
					}
					element.removeAttribute('style');
				});

				value = doc.documentElement.getElementsByTagName('BODY')[0].innerHTML;
			} else {
				value = value.replace(/<script\b.*\bscript>/ig, '')
							 .replace(/<script[^>]*>/ig, '')
							 .replace(/<link[^>]*>/ig, '')
							 .replace(/(\b)(on[a-z]+)\s*=/ig, "$1_$2=")
							 .replace(/<style\b.*\bstyle>/ig, '')
							 .replace(/<style[^>]*>/ig, '')
							 .replace(/(\b)style\s*=/ig, "$1_style=")
							 .replace(/(\b)cff_style\s*=/ig, "$1style=");

				value = $('<div></div>').append(value).html();
			}
		}

		return value;
	};

	$.fbuilder['htmlDecode'] = window['cff_html_decode'] = function(value)
	{
		value = String(value)
				.replace(/<script\b[^>]*>([\s\S]*?)<\/script>/gi, '')
				.replace(/<style\b[^>]*>([\s\S]*?)<\/style>/gi, '')
				.replace(/(\b)(on[a-z]+)\s*=/gi, "$1_$2=");
		if( /&(?:#x[a-f0-9]+|#[0-9]+|[a-z0-9]+);?/ig.test( value ) ) value = $( '<div/>' ).html( value ).html();
		return value;
	};

	$.fbuilder[ 'escapeSymbol' ] = function( value ) // Escape the symbols used in regulars expressions
	{
		return value.replace(/([\^\$\-\.\,\[\]\(\)\/\\\*\?\+\!\{\}])/g, "\\$1");
	};

	$.fbuilder[ 'parseVal' ] = function( value, thousandSeparator, decimalSymbol )
	{
		if( value == '' ) return 0;
		value += '';

		thousandSeparator = new RegExp( $.fbuilder.escapeSymbol( ( typeof thousandSeparator == 'undefined' ) ? ',' : thousandSeparator ), 'g' );
		decimalSymbol = new RegExp( $.fbuilder.escapeSymbol( ( typeof decimalSymbol == 'undefined' || /^\s*$/.test( decimalSymbol ) ) ? '.' : decimalSymbol ), 'g' );

		var t = value.replace( thousandSeparator, '' ).replace( decimalSymbol, '.' ).replace( /\s/g, '' ),
			p = /[+\-]?((\d+(\.\d+)?)|(\.\d+))(?:[eE][+\-]?\d+)?/.exec( t );

		return ( p ) ? p[0]*1 : '"' + value.replace(/'/g, "\\'").replace( /\$/g, '') + '"';
	};

    $.fbuilder[ 'showErrorMssg' ] = function( str ) // Display an error message
    {
        $( '.form-builder-error-messages' ).html( '<div class="error-text">' + str + '</div>' );
    };

    $.fbuilder[ 'loadMedia' ] = function( selector, type, as_tag )
    {
		as_tag = as_tag || false;

		var src_field = $( selector );

		if ( ! src_field.length ) return false;

		var	media = wp.media({
				title: 'Select Source',
				button: {
					text: 'Select Source'
				},
				multiple: false
		}).on('select',
			(function( field, type ){
				return function() {
					var regExp = new RegExp( type, 'i'),
						attachment = media.state().get('selection').first().toJSON();
					if( !regExp.test( attachment.mime ) )
					{
						alert( 'Invalid mime type' );
						return;
					}

					let val = attachment.url;
					if ( as_tag ) {
						switch (type) {
							case 'image' : val = '<img src="'+cff_esc_attr(val)+'">'; break;
							case 'audio' : val = '<audio src="'+cff_esc_attr(val)+'">'; break;
							case 'video' : val = '<video src="'+cff_esc_attr(val)+'">'; break;
						}
					}
					field.val( val ).trigger('change');
				};
			})( src_field, type )
		).open();
		return false;
    };

    $.fbuilder[ 'confirmationDialog' ] = function( title_text, message_text, yes_button_text, no_button_text,  callback_function ) {
        message_text = message_text || 'Are you sure you want to proceed with this action?';
        callback_function = callback_function || null;

        let dialog_src = `
        <div id="cp_calculatedfieldsf_action_dialog_overlay" style="position:fixed;top:0;left:0;width:100%;height:100%;background-color:rgba(0,0,0,0.5);z-index:999999;display:none;">
            <div id="cp_calculatedfieldsf_action_dialog" style="width:400px;max-width:90%;position:fixed;top:50%;left:50%;transform:translate(-50%, -50%);background-color:#fff;padding:20px;z-index:9999;display:none;">`+
				((title_text) ? `<div class="cp_calculatedfieldsf_action_dialog_title" style="font-weight:bold;">${title_text}</div>` : '')+
                `<div class="cp_calculatedfieldsf_action_dialog_message" style="margin-top:20px;margin-bottom:20px;">
                    ${message_text}
                </div>
                <div style="display:flex;justify-content:flex-end;width:100%;gap:5px;">`+
                    ((yes_button_text) ? `<button id="cp_calculatedfieldsf_confirm_action" class="button-primary">${yes_button_text}</button>` : '')+
                    ((no_button_text) ? `<button id="cp_calculatedfieldsf_cancel_action" class="button-secondary">${no_button_text}</button>` : '')+
				`</div>
            </div>
        </div>
        `;

        $('#cp_calculatedfieldsf_action_dialog_overlay').remove();
        $('body').append(dialog_src);

        let dialog = $('#cp_calculatedfieldsf_action_dialog'),
            overlay = $('#cp_calculatedfieldsf_action_dialog_overlay'),
            yes_button = dialog.find('#cp_calculatedfieldsf_confirm_action'),
            no_button = dialog.find('#cp_calculatedfieldsf_cancel_action');

        function closeDialog(evt) {
            overlay.hide();
            dialog.hide();
        }

        function onKeyDown(evt) {
            if (evt.keyCode === 27) {
                closeDialog();
            }
        }
        $(document).off('keydown', onKeyDown).on('keydown', onKeyDown);

        no_button.off('click').on('click', function (e) {
            closeDialog();
        });

        yes_button.off('click').on('click', function (e) {
            if (typeof callback_function === 'function') {
                if (callback_function()) {
                    closeDialog();
                }
            } else {
                closeDialog();
            }
        });

        overlay.show();
        dialog.show();
        if (dialog.find('input[type="text"]').length > 0) {
            let input = dialog.find('input[type="text"]').first();
            input.focus();
            input.off('keydown').on('keydown', function (e) {
                if (e.keyCode === 13) {
                    yes_button.trigger('click');
                }
            });
        } else {
            yes_button.focus();
        }
    };

    // fbuilder plugin
	$.fn.fbuilder = function(){
		var typeList = 	$.fbuilder.typeList,
			categoryList = $.fbuilder.categoryList;

		$.fbuilder[ 'getNameByIdFromType' ] = function( id )
			{
				for ( var i = 0, h = typeList.length; i < h; i++ )
				{
					if ( typeList[i].id == id )
					{
						return  typeList[i].name;
					}
				}
				return "";
			};

		for ( var i=0, h = typeList.length; i < h; i++ )
		{
			var category_id = typeList[ i ].control_category;

			if( typeof categoryList[ category_id ]  == 'undefined' )
			{
				categoryList[ category_id ] = { title : '', description : '', typeList : [] };
			}
			else if( typeof categoryList[ category_id ][ 'typeList' ]  == 'undefined' )
			{
				categoryList[ category_id ][ 'typeList' ] = [];
			}

			categoryList[ category_id ].typeList.push( i );
		}

		// I want to move the category 30 before 20.
		categoryList[19] = categoryList[30];
		categoryList.splice(30, 1);

		for ( var i in categoryList )
		{
			var modernPalette = !!document.querySelector('[data-cff-workspace]');
			var paletteCategory = modernPalette ? $('<section class="cff-palette-category">').attr('data-category', i).attr('data-title', categoryList[i].title).appendTo('#tabs-1') : $('#tabs-1');
			$('<h3>').attr('class', modernPalette ? 'cff-palette-category-title' : '').css('clear', 'both').text(categoryList[i].title).appendTo(paletteCategory);
			var controlsTarget = paletteCategory;
            if (i == 20) {
                controlsTarget = $('<div class="data-source-controls-category" role="button" tabindex="0" style="cursor:pointer;">')
                    .attr('aria-label', categoryList[i].title)
                    .on('click', function () {
                        $('#cff-video-tutorial-ds-modal').css({'opacity': 0, 'display': 'block'}).animate({'opacity': 1}, 'fast');
                    })
                    .on('keydown', function (event) {
                        if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); this.click(); }
                    })
                    .appendTo(paletteCategory);
            }

			if( typeof categoryList[ i ][ 'typeList' ]  != 'undefined' )
			{
				for( var j = 0, k = categoryList[ i ].typeList.length; j < k; j++ )
				{
					var index = categoryList[ i ].typeList[ j ];
                    controlsTarget.append('<div '+(i == 20 ? 'disabled style="pointer-events:none;"' : '')+' class="button itemForm width48" id="'+typeList[ index ].id+'" aria-label="'+cff_esc_attr(typeList[ index ].name)+'" title="'+cff_esc_attr(typeList[ index ].name)+'" tabindex="'+(i == 20 ? '-1' : '0')+'">'+cff_sanitize(typeList[ index ].name, true)+'</div>');
				}
			}

			if( typeof categoryList[ i ][ 'description' ] != 'undefined' && !/^\s*$/.test( categoryList[ i ][ 'description' ] ) )
			{
				paletteCategory.append('<div class="category-description" style="display:block;clear:both;">'+categoryList[ i ].description+'</div>');
			}

			if (i == 20 && !modernPalette) controlsTarget.append('<div style="clear:both;"></div>');
		}

		$("#tabs-1").append('<div class="clearer"></div>');
		$( ".button").button();
        $(document).on('mousedown', function(){$.fbuilder.mousedown = 1;})
                   .on('mouseup', function(){$.fbuilder.mousedown = 0;})
                   .on('mouseover', '.ctrlsColumn .itemForm:not(#fCalculated)', function(){
                       $(this).addClass('button-primary');
                   })
                   .on('mouseout', '.ctrlsColumn .itemForm', function(){
                        if(!('mousedown' in $.fbuilder) || !$.fbuilder.mousedown)
                                $(this).removeClass('button-primary');
                   });

		// Create a items object
		var items = [],
            fieldsIndex = {},
            inRepeaterNames = {},
            selected = -3;

		$.fbuilder[ 'editItem' ] = function( id )
			{
				let scrollTopFlag = (selected != id);
                selected = id;

                try
                {
					$('#tabs-2').html( items[id].showAllSettings() );
					if ( scrollTopFlag ) $('#tabs-2')[0].scrollTop = 0;
                } catch (e) { if( 'console' in window ) console.log(e); }
                items[id].editItemEvents();
				setTimeout(function(){
                    try{
                        $('#tabs-2 .choicesSet select:visible, #tabs-2 .cf_dependence_field:visible, #tabs-2 #sSelectedField, #tabs-2 #sFieldList').on('mouseover focus', function(){
                            if( !$(this).data('select2') )
                                $(this).select2().on('select2:open', function(){
    								$('.select2-container').addClass('cff-ctrl-select2');
    							});
                        });
                    }catch(e){}}, 10);
			};

		$.fbuilder[ 'removeItem' ] = function( index, confirm, reload )
			{
				confirm = confirm || false;
                reload  = (typeof reload == 'undefined' ) ? true : reload;

				let itemToDelete = items[ index ],
					name = itemToDelete['name'];

				if ( confirm ) {
					// Check if the field is being used by another field.
					let aux = function(item) {
							return item['name'] + (item['title'] != '' ? ' ('+item['title']+')': '');
						},
						reg  = new RegExp("\\b"+name+"\\b"),
						elements = [],
						mssg = "";

					if ( 'fields' in itemToDelete && Array.isArray( itemToDelete['fields'] ) && itemToDelete['fields'].length ) {
						elements = itemToDelete['fields'];
						mssg = "This action will delete the current and contained fields:";
					} else {
						mssg = "The field to delete is used in:";
						for ( let i in items ) {
							let item = items[i];
							if (
								'name' in item &&
								item['name'] != name
							) {
								if ( 'eq' in item && reg.test( item.eq ) ) {
									elements.push( aux(item) + ' - EQUATION' );
								} else if (
									'isDataSource' in item &&
									'active' in item &&
									'list' in item &&
									item['active'] in item['list'] &&
									reg.test( JSON.stringify( item['list'][item['active']] ) )
								) {
									elements.push( aux(item) + ' - DS SETTINGS' );
								}
							}
						}
					}

					if (
						elements.length &&
						! window.confirm( "Warning: Deletion Confirmation. "+mssg+"\n\n" + elements.join("\n") + "\n\nAre you sure you want to proceed with the deletion? This action cannot be undone." )
					) {
						return false;
					}
				}

				$.fbuilder['deletedFields'][name] = 0;
				if( typeof items[ index ][ 'remove' ] != 'undefined' ) items[ index ][ 'remove' ]();
				items[ index ] = 0;
				// Free the design-groups state for the deleted field (and its sub-fields, if container)
				fbuilderjQuery.fbuilder['cleanupDesignGroupsState']( name );
				if ( 'fields' in itemToDelete && Array.isArray( itemToDelete['fields'] ) ) {
					let fieldsIndex = $.fbuilder['fieldsIndex'] || {};
					for ( let fi = 0; fi < itemToDelete['fields'].length; fi++ ) {
						let sub = fieldsIndex[ itemToDelete['fields'][ fi ] ];
						if ( sub && sub.name ) fbuilderjQuery.fbuilder['cleanupDesignGroupsState']( sub.name );
					}
				}

                if( reload ) { // Do not load the deleted fields when it is being deleted from an container field.
                    items = $.grep(items, function (e) { return (e != 0); });
                    $.fbuilder.reloadItems();
                }

				selected = -2;
				$('#tabs').tabs("option", "active", 0);
				return true;
			};

		$.fbuilder[ 'duplicateItem' ] = function( index, parentItem )
			{
				var n = 0, i, h, item, nIndex, duplicate = items[index];
				for ( i in fieldsIndex ) if( /fieldname/.test( i ) ) n = Math.max( parseInt( i.replace( /fieldname/g,"" ) ), n );

				item = $.extend( true, {}, duplicate, { name:"fieldname"+(n+1) } );
				if( typeof item[ 'fields' ] != 'undefined' && typeof item[ 'duplicateItem' ] != 'undefined') item[ 'fields' ] = [];
				if( typeof parentItem != 'undefined' ) item[ 'parent' ] = parentItem;
				else
				{
					/* Check if the parent is a container, and insert the new item as child of parent */
					if(
						duplicate[ 'parent' ] != '' &&
						typeof items[ fieldsIndex[ duplicate[ 'parent' ] ] ][ 'duplicateItem' ] != 'undefined'
					)
					items[ fieldsIndex[ duplicate[ 'parent' ] ] ][ 'duplicateItem' ]( duplicate.name, item['name'] );
				}

				// Insert the duplicated item just below the original
				nIndex = index*1+1;
				items.splice( nIndex, 0,  item);
				fieldsIndex[ item[ 'name' ] ] = nIndex;
				i = nIndex; h = items.length;
				for ( i; i<h; i++ ) // Correct the rest of indices
				{
					items[i].index = i;
					fieldsIndex[ items[i].name ] = i;
				}

				// The duplicated item is a container
				if( typeof item[ 'duplicateItem' ] != 'undefined' )
				{
					// Alert Message
					if( !$.fbuilder[ 'displayedDuplicateContainerMessage' ] )
					{
						alert( $.fbuilder[ 'duplicateContainerMessage' ] );
						$.fbuilder[ 'displayedDuplicateContainerMessage' ] = true;
					}

					i = 0; h = duplicate[ 'fields' ].length;
					for( i; i < h; i++ )
					{
						item[ 'fields' ][ i ] = $.fbuilder[ 'duplicateItem' ]( fieldsIndex[duplicate[ 'fields' ][ i ]], item[ 'name' ] );
					}
				}
				return item[ 'name' ];
			};

		$.fbuilder[ 'editForm' ] = function()
			{
				$('#tabs-3').html(theForm.showAllSettings());
				$('#tabs-3')[0].scrollTop = 0;
				selected = -1;

                $("#calculated-fields-form-category-mirror").on( 'keyup', function()
				{
					$('[name="calculated-fields-form-category"]').val($(this).val());
				});

				$("#fTitle").on( 'keyup', function()
				{
					theForm.title = $(this).val();
					$.fbuilder.reloadItems({'form':1});
				});

				$("#fErrorBubbleArrow").on( 'keyup', function()
				{
					theForm.errorbubblearrow = $(this).val();
					$.fbuilder.reloadItems({'form':1});
				});

				$("#fTitleTag").on( 'change', function()
				{
					theForm.titletag = $(this).val();
					$.fbuilder.reloadItems({'form':1});
				});

				$("[name='fTextAlign']").on( 'click', function()
				{
					theForm.textalign = $("[name='fTextAlign']:checked").val();
					$.fbuilder.reloadItems({'form':1});
				});

				$("#fHeaderColor").on('change input', function()
				{
					theForm.headertextcolor = $(this).val();
					$.fbuilder.reloadItems({'form':1});
				});

				$("#fEvalEquations").on( 'click', function()
				{
					theForm.evalequations = ($(this).is( ':checked' )) ? 1 : 0;
					$.fbuilder.reloadItems({'form':1});
				});

				$("#fEvalEquationsDelay").on( 'click', function()
				{
					theForm.evalequations_delay = ($(this).is( ':checked' )) ? 1 : 0;
					$.fbuilder.reloadItems({'form':1});
				});

				$("#fAnimateForm").on( 'click', function()
				{
					theForm.animate_form = ($(this).is( ':checked' )) ? 1 : 0;
					$.fbuilder.reloadItems({'form':1});
				});

				$("#fAnimationEffect").on( 'change', function()
				{
					theForm.animation_effect = $(this).val();
					$.fbuilder.reloadItems({'form':1});
				});

				$("[name='fEvalEquationsEvent']").on( 'change', function()
				{
					theForm.evalequationsevent = $("[name='fEvalEquationsEvent']:checked").val();
					$.fbuilder.reloadItems({'form':1});
				});

				$("#fDirection").on( 'click', function()
				{
					theForm.direction = $(this).val();
					$.fbuilder.reloadItems({'form':1});
				});

				$("#fLoadingAnimation").on( 'click', function()
				{
					theForm.loading_animation = ($(this).is( ':checked' )) ? 1 : 0;
					$.fbuilder.reloadItems({'form':1});
				});

				$("#fAutocomplete").on( 'click', function()
				{
					theForm.autocomplete = ($(this).is( ':checked' )) ? 1 : 0;
					$.fbuilder.reloadItems({'form':1});
				});

				$("#fPersistence").on( 'click', function()
				{
					theForm.persistence = ($(this).is( ':checked' )) ? 1 : 0;
					$.fbuilder.reloadItems({'form':1});
				});

				$("#fDescription").on( 'keyup', function()
				{
					theForm.description = $(this).val();
					$.fbuilder.reloadItems({'form':1});
				});

				$("#fLayout").on( 'change', function()
				{
					theForm.formlayout = $(this).val();
					$.fbuilder.reloadItems();
				});

				$("#fTemplate").on( 'change', function()
				{
					theForm.formtemplate = $(this).val();
					var template 	= $.fbuilder.showSettings.formTemplateDic[ theForm.formtemplate ],
						thumbnail	= '',
						description = '';

					if( typeof template != 'undefined' )
					{
						if( typeof template[ 'thumbnail' ] != 'undefined' )
						{
							thumbnail = '<img src="' + cff_esc_attr(template[ 'thumbnail' ]) + '" alt="'+ cff_esc_attr( 'title' in template ? template['title'] : 'Template thumbnail' )+'">';
						}
						if( typeof template[ 'description' ] != 'undefined' )
						{
							description = template[ 'description' ];
						}
					}
					$( '#fTemplateThumbnail' ).html( thumbnail );
					$( '#fTemplateDescription' ).html( cff_sanitize(description, true) );
					$.fbuilder.reloadItems({'form':1});
				});

				$("#fCustomStyles").on( 'change', function()
				{
					theForm.customstyles = $(this).val();
					$.fbuilder.reloadItems({'form':1});
				});

				// CSS Editor and coloris
				$('.cff-form-settings-tabs-headers .cff-field-settings-tab-header-advanced').on('click', function(){
					$.fbuilder['advancedSettingsColorEvents']();
					setTimeout(function(){
						if( 'codeEditor' in wp)
						{
							if($('#tabs-3 .CodeMirror').length) return;
							var cssEditorSettings = wp.codeEditor.defaultSettings ? _.clone( wp.codeEditor.defaultSettings ) : {},
								editor;
							cssEditorSettings.codemirror = _.extend(
								{},
								cssEditorSettings.codemirror,
								{
									indentUnit: 2,
									tabSize: 2,
									mode: 'css'
								}
							);
							editor = wp.codeEditor.initialize( $('#fCustomStyles'), cssEditorSettings );
							editor.codemirror.on('change', function(cm){ $('#fCustomStyles').val(cm.getValue()).trigger('change');});
							editor.codemirror.on('keydown', function(cm, evt){
								if ( 'Escape' == evt.key && $('.CodeMirror-hint').length ) {
									evt.stopPropagation();
								}
							});

							const container = $('#fCustomStyles').closest('.cff-editor-container');
							function setFullscreen(fullscreen) {
								container.toggleClass('fullscreen', fullscreen);
								container.closest('#tabs-3').css('overflow-y', fullscreen ? 'hidden' : 'auto');
								container.closest('.ctrlsColumn').css('z-index', fullscreen ? 99991 : 999);
								if (!fullscreen && 'lockToBuilder' in $.fbuilder) $.fbuilder.lockToBuilder();
								try { editor.codemirror.refresh(); } catch (e) {}
							}
							container.find('.cff-editor-extend-shrink, #cff-fullscreen-shrink').on('click', function(){
								setFullscreen(!container.hasClass('fullscreen'));
							});
							container.closest('form')
								.off('cff-payment-settings-invalid.cffCssEditor')
								.on('cff-payment-settings-invalid.cffCssEditor', function(){
									if (container[0].isConnected && container.hasClass('fullscreen')) setFullscreen(false);
								});
						}
					}, 300);
				});

				// Advanced section
				$(document).off("keyup change", '[name^="advanced[css]"]');
				$(document).on("keyup change", '[name^="advanced[css]"]', function(e) {
					$.fbuilder['updateAdvancedSettings'](theForm, $(this).attr('data-cff-css-component'));
					$.fbuilder.reloadItems({'form':1});
				});
                $(document).off('click', '.cff-css-rule-delete');
				$(document).on('click', '.cff-css-rule-delete', function(e) {
					$(this).closest('.css-rule').remove();
					$.fbuilder['updateAdvancedSettings'](theForm, $(this).attr('data-cff-css-component'));
					$.fbuilder.reloadItems({'form':1});
				});
				// Visual design controls (form-level)
				$(document).off("input change", '[data-cff-component]');
				$(document).on("input change", '[data-cff-component]', function(e) {
					$.fbuilder['updateAdvancedSettings'](theForm, $(this).attr('data-cff-component'));
					$.fbuilder.reloadItems({'form':1});
				});
				$(document).off('click', '.cff-design-button-group__btn');
				$(document).on('click', '.cff-design-button-group__btn', function(e) {
					e.preventDefault();
					let $btn = $(this);
					$btn.siblings('.cff-design-button-group__btn').removeClass('button-primary');
					$btn.addClass('button-primary');
					$.fbuilder['updateAdvancedSettings'](theForm, $btn.attr('data-cff-component'));
					$.fbuilder.reloadItems({'form':1});
				});
			};

		$.fbuilder[ 'defineGeneralEvents' ] = function()
			{
				$(document).off('change.cffPriceValidation', '#request_cost_sum, [name="check_request_cost"], #request_cost_equation').on('change.cffPriceValidation', '#request_cost_sum, [name="check_request_cost"], #request_cost_equation', function(){
						$.fbuilder.updatePriceValidationSettings(items);
					});
				// Fields settings tabs
				$( document ).on( 'click', '.cff-field-settings-tab-header-basic:not(.cff-field-settings-tab-active), .cff-field-settings-tab-header-advanced:not(.cff-field-settings-tab-active)' , function(){
					$('.cff-field-settings-tab-active').removeClass('cff-field-settings-tab-active');
					$(this).addClass('cff-field-settings-tab-active');
					$('.cff-field-settings-tab-body-active').removeClass('cff-field-settings-tab-body-active');
					if( $(this).hasClass('cff-field-settings-tab-header-basic') ) {
						$('.cff-field-settings-tab-body-basic').addClass('cff-field-settings-tab-body-active');
					} else {
						$('.cff-field-settings-tab-body-advanced').addClass('cff-field-settings-tab-body-active');
						$.fbuilder['advancedSettingsColorEvents']();
					}
				});

				// Fields events
				$(document).on(
					{
						'click' : function(evt){
							$.fbuilder[ 'editItem' ]($(this).attr("id").replace("field-",""));
							$( '#fieldlist .ui-selected' ).removeClass("ui-selected");
							$(this).addClass("ui-selected");
							$('#tabs').tabs("option", "active", 1);
							evt.stopPropagation();
						},
						'mouseover' : function(evt){
							$(this).addClass("ui-over");
							evt.stopPropagation();
						},
						'mouseout' : function(evt){
							$(this).removeClass("ui-over");
							evt.stopPropagation();
						}
					},
					'.fields'
				);

				$(document).on('focus', '.field', function(){$(this).trigger('blur');});

				// Handle events
				$(document).on('click', '.fields .remove', function(evt){
					evt.stopPropagation();
					$.fbuilder[ 'removeItem' ]( $(this).closest('.fields').attr("id").replace("field-",""), true );
				});

				$(document).on('click', '.fields .copy', function(evt){
					evt.stopPropagation();
					$.fbuilder[ 'duplicateItem' ]($(this).closest('.fields').attr("id").replace("field-",""));
					// $('#tabs').tabs("option", "active", 0);
					$.fbuilder.reloadItems();
				});

				$(document).on('click', '.fields .open-design', function(evt){
					evt.stopPropagation();
					$.fbuilder['editItem']($(this).closest('.fields').attr("id").replace("field-",""));
					$('#tabs-2 .cff-field-settings-tab-header-advanced').trigger('click');
				});

				$(document).on('click', '.fform .open-form-design', function(evt){
					evt.stopPropagation();
					$.fbuilder['editForm']();
					$('.cff-form-settings-tabs-headers .cff-field-settings-tab-header-advanced').trigger('click');
				});

				$(document).on('click', '.fields .collapse', function(evt){
					evt.stopPropagation();
					var f = $(this).closest('.fields'),
						i = f.attr("id").replace("field-",""),
						item = ffunct.getItems()[i];

					item['collapsed'] = true;
					f.addClass('collapsed');
					$.fbuilder.reloadItems({'field': item});
				});

				$(document).on('click', '.fields .uncollapse', function(evt){
					evt.stopPropagation();
					var f = $(this).closest('.fields'),
						i = f.attr("id").replace("field-",""),
						item = ffunct.getItems()[i];

					item['collapsed'] = false;
					f.removeClass('collapsed');
					$.fbuilder.reloadItems({'field': item});
				});

                // Keyboard shortcuts
                $(document).on('keydown', function(e) {
                    if (
                        (e.ctrlKey || e.metaKey) &&
                        (e.key === 'd' || e.key === 'm' || e.key === 'l' || e.key === 'u')
                    ) {
                        // Check if the form builder is in the viewport.
                        let b = $('#fbuilder'),
                            bTop = b.offset().top,
                            bBottom = bTop + b.outerHeight(),
                            w = $(window),
                            vpTop = w.scrollTop(),
                            vpBottom = vpTop + w.height();
                        if(vpBottom <= bTop || vpTop >= bBottom) return;

                        e.preventDefault();
                        let f = $('.fields.ui-selected');
                        if(f.length == 0) return; // no field selected.

                        // Apply.
                        switch(e.key) {
                            case 'd':
                                f.find('.copy').trigger('click');
                                break;
                            case 'm':
                                f.find('.remove').trigger('click');
                                break;
                            case 'l':
                                f.find('.collapse').trigger('click');
                                break;
                            case 'u':
                                f.find('.uncollapse').trigger('click');
                                break;
                        }
                        return false;
                    }
                });

				// Title and subtitle section events
				$(document).on(
					{
						'mouseover' : function(){
							$(this).addClass("ui-over");
						},
						'mouseout' : function(){
							$(this).removeClass("ui-over");
						},
						'click' : function(evt){
							evt.stopPropagation();
							$('#tabs').tabs("option", "active", 2);
							$.fbuilder.editForm();
							$(this).siblings().removeClass("ui-selected");
							$(this).addClass("ui-selected");
						}
					},
					'.fform'
				);

				// Dashboard event
				$(document).on('click', '.expand-shrink', function(){
					$(this).toggleClass( 'ui-icon-triangle-1-e ui-icon-triangle-1-w' );
					$('.form-builder .ctrlsColumn').toggleClass( 'expanded' );
				});

				$(document).on('click', '#fbuilder', function(evt)
					{
						evt.stopPropagation();
						selected = -2;
						$(".fform").removeClass("ui-selected")
						$( '#fieldlist .ui-selected' ).removeClass("ui-selected");
						$('#tabs').tabs("option", "active", 0);
					}
				);

				$(document).on('click', '.cff-form-builder-extend-shrink [name="cff_expand_btn"]', function(){
					$('#metabox_form_structure').addClass('fullscreen');
					document.getElementById('metabox_form_structure').scrollIntoView();
				});

				$(document).on('click', '.cff-form-builder-extend-shrink [name="cff_shrink_btn"]', shrinkBuilder);

				$(document).on('keydown', function(evt){
					if ( 'Escape' == evt.key ) {
						if ( $('#cff-advanced-equation-editor:visible').length ) {
							return;
						} else if ( $('.cff-editor-container.fullscreen').length ) {
                            $('.cff-editor-container.fullscreen .cff-editor-extend-shrink').trigger('click');
						} else if ( $('#metabox_form_structure.fullscreen').length ) {
                            $('#metabox_form_structure.fullscreen .cff-form-builder-extend-shrink [name="cff_shrink_btn"]').trigger('click');
						}
					}
				});
			};

		$.fbuilder[ 'reloadItems' ] = function( args )
			{
                // Scroll history
                let dashboardScrollHistory = document.getElementById('fbuilder').scrollTop;

// console.time('debugging');

				function replaceFieldTags( field )
				{
					if( typeof field[ 'display' ] != 'undefined' )
					{
						var e  = $('.'+field['name']),
							n  = $(field.display().replace(/(\b)fields(\b)/i, '$1fields$2'+('fieldlayout' in field && field.fieldlayout != 'default' ? ' '+field.fieldlayout : ''))),
							as = true; // Call after_show

						if( n.find( '.dfield:eq(0)>.fcontainer>.fieldscontainer').length )
						{
							n.find( '.dfield:eq(0)>.fcontainer>.fieldscontainer')
							 .replaceWith( e.find( '.dfield:eq(0)>.fcontainer>.fieldscontainer' ) );
							as = false;
						}
						e.replaceWith(n);
						if( as && typeof field[ 'after_show' ] != 'undefined') field.after_show();
						$("#field-"+field.index).addClass("ui-selected");
					}
				} // End replaceFieldTags

				function replaceTitleDescTags()
				{
					$("#formheader").html(theForm.display());
				} // End replaceTitleDescTags

				var default_args = {
						'field' : {},
						'form'  : false
					};

				args = $.extend(true, {}, default_args, ( typeof args != 'undefined' ) ? args : {} );
				if( !$.isEmptyObject( args[ 'field' ] ) )
				{
					replaceFieldTags( args[ 'field' ] );
					if ( 'title' in args[ 'field' ] && 'name' in args[ 'field' ] ) {
						let text = cff_esc_attr(args[ 'field' ].name+' ('+cff_sanitize(args[ 'field' ].title, true)+')');
						$('#request_cost option[value="'+args[ 'field' ]['name']+'"]').text(text);
						$('[name="paypal_recurrent_field"] option[value="'+args[ 'field' ]['name']+'"]').text(text);
						$('#request_cost_sum option[value="'+args[ 'field' ]['name']+'"]').text(text);
						if ($.fn.select2) $('#request_cost_sum').select2();
					}
					if (args.refreshRequestCost) updateRequestCostFields(items);
				}
				else if( args['form'] )
				{
					replaceTitleDescTags();
				}
				else
				{
					var	email_str = '', // email fields list
						cu_user_email_field = $('#cu_user_email_field'),
						cu_user_email_fields_list = (cu_user_email_field.val() || cu_user_email_field.attr("def") || '').split( ',' ),

						cost_sum_str = '',  // fields list for paypal request
						request_cost = $('#request_cost').val() ?? $('#request_cost').attr("def"),
						request_cost_sum = $('#request_cost_sum').attr("def"),

						recurrent_str = '', // fields list for recurrent payments
						paypal_recurrent_field = $('[name="paypal_recurrent_field"]').attr("def"),

						paypal_price_field = $('#paypal_price_field').attr("def"), // fields for times intervals in recurrent payments
						interval_fields_str = '<option value="" '+( ('' == paypal_price_field ) ? "selected" : "" )+'> ---- No ---- </option>';

					request_cost_sum = request_cost_sum.split(',').filter(function(item) {
						return /fieldname\d+/i.test(item);
					});

					// Set the correct fields alignment class
					for ( var i=0, h = $.fbuilder.showSettings.formlayoutList.length; i < h; i++ )
					{
						$("#fieldlist").removeClass( $.fbuilder.showSettings.formlayoutList[i].id );
					}
					$("#fieldlist").addClass(theForm.formlayout);

					replaceTitleDescTags();
					$("#fieldlist").html("");
					fieldsIndex = {};

					inRepeaterNames = {};
					for ( var i = 0, h = items.length; i < h; i++ )
					{
						if ( items[i].ftype === 'frepeater' && Array.isArray(items[i].fields) )
						{
							for ( var j = 0, l = items[i].fields.length; j < l; j++ )
							{
								inRepeaterNames[ items[i].fields[j] ] = items[i]['name'];
							}
						}
					}

					$.fbuilder[ 'intializeDeletedFields' ]();
					var item, playlist_html = '';
					for ( var i=0, h = items.length; i < h; i++ )
					{
						item = items[i];

						item.index = i;
						item.parent = '';
						fieldsIndex[ item.name ] = i;

						if( i == selected && $('#tabs').tabs("option", "active") != 1 ) $.fbuilder[ 'editItem' ]( i );
						playlist_html += item.display( i == selected ? 'ui-selected' : '' ).replace(/(\b)fields(\b)/i, '$1fields$2'+('fieldlayout' in item && item.fieldlayout != 'default' ? ' '+item.fieldlayout : ''));

						if ($.fbuilder.inRepeater(item.name)) continue; // Skip Repeater children

						// Email fields
						if (item.ftype=="femail" || item.ftype=="femailds")
						{
							email_str += '<option value="'+cff_esc_attr(item.name)+'" '+( ( cu_user_email_fields_list.indexOf( item.name ) != -1 ) ? "selected" : "" )+'>'+cff_esc_attr(item.name+' ('+cff_sanitize(item.title, true)+')')+'</option>';
						}
						else
						{
							const toExclude = item?.exclude || false;
							const isSum = $.fbuilder.priceValidationEligible(item, request_cost);

							if (!toExclude) {
								if(isSum) {
									const option_text = cff_esc_attr(item.name+'('+cff_sanitize(item.title, true)+')');
									cost_sum_str += '<option value="'+cff_esc_attr(item.name)+'" '+( ( request_cost_sum.indexOf( item.name ) != -1 ) ? "selected" : "" )+'>'+option_text+'</option>';
								}

								// Recurrent Payments
								if (item.ftype=="fradio" || item.ftype=="fdropdown" || item.ftype=="fCalculated")
								{
									recurrent_str += '<option value="'+cff_esc_attr(item.name)+'" '+( ( item.name == paypal_recurrent_field ) ? "selected" : "" )+'>'+cff_esc_attr(item.name+' ('+cff_sanitize(item.title, true)+')')+'</option>';
								}

								// Times Intervals
								interval_fields_str += '<option value="'+cff_esc_attr(item.name)+'" '+( ( item.name == paypal_price_field ) ? "selected" : "" )+'>'+cff_esc_attr(cff_sanitize(item.title, true))+'</option>';
							}
						}
					}
					$("#fieldlist").html( playlist_html );
					$.fbuilder[ 'purgeDeletedFields' ]();

					// Assign the email fields to the "cu_user_email_field" list
					cu_user_email_field.html(email_str);

					// Assign the fields to the "request_cost" list
					updateRequestCostFields(items);
					$('#request_cost_sum').html(cost_sum_str);
					if ($.fn.select2) $('#request_cost_sum').select2();

					// Assign the fields to the "paypal_recurrent_field" list
					$('[name="paypal_recurrent_field"]').html(recurrent_str);

					// Assign the fields to the "paypal_price_field" list
					$('#paypal_price_field').html(interval_fields_str);

					for ( var i=0, h = items.length; i < h; i++ )
					{
						if( typeof items[ i ].after_show != 'undefined' ) items[ i ].after_show();
					}
				}

				$.fbuilder.updatePriceValidationSettings(items);
				ffunct.saveData("form_structure");
// console.timeEnd('debugging');
                $(document).trigger('cff_reloadItems', [items]);
				$(document).on('mouseover', '.arrow.ui-icon.ui-icon-grip-dotted-vertical', function(){ $(this).attr('title', 'Drag and drop handler')});
				$(document).on('mouseover', '.sticker i', function(){ $(this).attr('title', 'Column identifier')});
				$('.arrow.ui-icon.ui-icon-grip-dotted-vertical').each(function () {
					$(this).attr({
						'role': 'button',
						'aria-label': 'Drag and drop handler',
						'tabindex': '0'
					});
				}).off('keydown.cff-handle').on('keydown.cff-handle', function(e) {
					if (e.key === 'Enter' || e.key === ' ') {
						e.preventDefault();
						$(this).trigger('mousedown');
					}
				});
                // Restore scroll position in the dashboard after reload.
                document.getElementById('fbuilder').scrollTop = dashboardScrollHistory;
			};

		var fform=function(){};
		$.extend(
			true,
			fform.prototype,
			{
				title:"Untitled Form",
				titletag:"H2",
				textalign:"default",
				headertextcolor:"",
				description:"This is my form. Please fill it out. It's awesome!",
				formlayout:"top_aligned",
				formtemplate:$.fbuilder.default_template,
                evalequations:1,
                evalequations_delay:0,
                evalequationsevent:2,
				direction:'ltr',
                loading_animation:0,
                autocomplete:1,
				persistence:0,
                animate_form:0,
                animation_effect:'fade',
				customstyles:"",
				advanced: { css : {} },
				initAdv: function(){
					if ( ! ( 'header' in this.advanced.css ) ) this.advanced.css.header = {label: 'Form header',rules:{}};
					if ( ! ( 'title' in this.advanced.css ) ) this.advanced.css.title = {label: 'Form title',rules:{}};
					if ( ! ( 'description' in this.advanced.css ) ) this.advanced.css.description = {label: 'Form description',rules:{}};
					if ( ! ( 'form' in this.advanced.css ) ) this.advanced.css.form = {label: 'Form area',rules:{}};
					if ( ! ( 'buttons' in this.advanced.css ) ) this.advanced.css.buttons = {label: 'Form context buttons (Next page, Previous page, Apply coupon, Submit)',rules:{}};
					if ( ! ( 'buttons_hover' in this.advanced.css ) ) this.advanced.css.buttons_hover = {label: 'Form context buttons hover',rules:{}};
					if ( ! ( 'tooltips_icons' in this.advanced.css ) ) this.advanced.css.tooltips_icons = {label: 'Icons for instructions for users tooltips',rules:{}};
					if ( ! ( 'tooltips' in this.advanced.css ) ) this.advanced.css.tooltips = {label: 'Instructions for users tooltips',rules:{}};
					if ( ! ( 'thanks_popup' in this.advanced.css ) ) this.advanced.css.thanks_popup = {label: 'Thanks message popup',rules:{}};
					if ( ! ( 'close_thanks_popup' in this.advanced.css ) ) this.advanced.css.close_thanks_popup = {label: 'Thanks message popup close icon',rules:{}};
					if ( ! ( 'error_popup' in this.advanced.css ) ) this.advanced.css.error_popup = {label: 'Error message popup',rules:{}};
					if ( ! ( 'close_error_popup' in this.advanced.css ) ) this.advanced.css.close_error_popup = {label: 'Error popup close icon',rules:{}};
					if ( ! ( 'error_bubble' in this.advanced.css ) ) this.advanced.css.error_bubble = {label: 'Error bubbles',rules:{}};
					if ( ! ( 'error_bubble_arrow' in this.advanced.css ) ) this.advanced.css.error_bubble_arrow = {label: 'Error bubble arrow',rules:{'border-bottom-color':''}, 'restrict':true};
					if ( ! ( 'required_field_asterisk' in this.advanced.css ) ) this.advanced.css.required_field_asterisk = {label: 'Asterisk for required fields',rules:{}};
					let index = [ 'header', 'title', 'description', 'form', 'buttons', 'buttons_hover', 'tooltips_icons', 'tooltips', 'thanks_popup', 'close_thanks_popup', 'error_popup', 'close_error_popup', 'error_bubble', 'error_bubble_arrow', 'required_field_asterisk'];
					let css = {};

					for( let i in index ) {
						css[index[i]] = this.advanced.css[index[i]];
					}
					this.advanced.css = css;
				},
				display:function()
				{
					let css = '', empty_class = '', title = this.title, description = this.description;
					if(this.textalign != 'default') css+='text-align:'+this.textalign+';'
					if(this.headertextcolor != '') css+='color:'+this.headertextcolor+';';
					if( /^\s*$/.test(title+''+description) ) {
						empty_class = 'no_title';
						title = '{ Form Title and Description Here }';
					}

					return '<div class="fform '+empty_class+'" id="field"><div class="cff-field-controls"><div title="Open form design settings" class="open-form-design ui-icon ui-icon-pencil"></div></div><div class="arrow ui-icon ui-icon-play "></div><'+this.titletag+' style="'+css+'">'+cff_sanitize(title, true)+'</'+this.titletag+'><span style="display:block;'+css+'">'+cff_sanitize(description, true)+'</span></div>';
				},

				showAllSettings:function()
				{
					this.initAdv();
					var me 			= this,
						layout 	    = '',
						template    = '<option value="">Use default template</option>',
						thumbnail   = '',
						description = '',
						selected    = '',
						str 		= '';

					for ( var i = 0; i< $.fbuilder.showSettings.formlayoutList.length; i++ )
					{
						layout += '<option value="'+cff_esc_attr($.fbuilder.showSettings.formlayoutList[i].id)+'" '+(($.fbuilder.showSettings.formlayoutList[i].id==me.formlayout)?"selected":"")+'>'+cff_esc_attr($.fbuilder.showSettings.formlayoutList[i].name)+'</option>';
					}

					for ( var i in $.fbuilder.showSettings.formTemplateDic )
					{
						if( /^\s*$/.test( i ) ) break;
						selected = '';
						if( $.fbuilder.showSettings.formTemplateDic[i].prefix==me.formtemplate )
						{
							selected = 'SELECTED';
							if( typeof $.fbuilder.showSettings.formTemplateDic[i].thumbnail != 'undefined' )
							{
								thumbnail = '<img src="'+cff_esc_attr($.fbuilder.showSettings.formTemplateDic[i].thumbnail)+'" alt="' + cff_esc_attr( 'title' in $.fbuilder.showSettings.formTemplateDic[i] ? $.fbuilder.showSettings.formTemplateDic[i]['title'] : 'Template thumbnail') + '">';
							}

							if( typeof $.fbuilder.showSettings.formTemplateDic[i].description != 'undefined' )
							{
								description = $.fbuilder.showSettings.formTemplateDic[i].description;
							}
						}

						template += '<option value="'+cff_esc_attr($.fbuilder.showSettings.formTemplateDic[i].prefix)+'" ' + selected + '>'+cff_esc_attr($.fbuilder.showSettings.formTemplateDic[i].title)+'</option>';
					}

					str = '<div class="cff-field-settings-tabs-headers cff-form-settings-tabs-headers">'+
						'<div class="cff-field-settings-tab-header-basic cff-field-settings-tab-active">Basic Settings</div>'+
						'<div class="cff-field-settings-tab-header-advanced">Advanced Settings</div>'+
						'<div class="cff-field-settings-tabs-border"></div>'+
					'</div>'+
					'<div class="cff-field-settings-tabs-bodies">'+
						'<div class="cff-field-settings-tab-body-basic cff-field-settings-tab-body-active">';

					str += '<div><label for="calculated-fields-form-category-mirror">Form Category</label><input type="text" class="large" name="calculated-fields-form-category-mirror" id="calculated-fields-form-category-mirror" value="'+cff_esc_attr( $('[name="calculated-fields-form-category"]').val() )+'" list="calculated-fields-form-categories" /></div>'+
					'<div><label for="fTitle">Form Name (Title)</label><input type="text" class="large" name="fTitle" id="fTitle" value="'+cff_esc_attr(me.title)+'" /></div>'+
					'<div><label for="fTitleTag">Form Name Tag</label><select class="large" id="fTitleTag" name="fTitleTag">'+
					['H1', 'H2', 'H3', 'H4', 'H5', 'H6'].reduce(function(o, t){ return o += '<option value="'+t+'" '+(t == me.titletag ? 'SELECTED' : '')+'>'+t+'</option>';}, '')+
					'</select></div>'+
					'<div><label for="fDescription">Description</label><textarea class="large" name="fDescription" id="fDescription">'+cff_esc_attr(me.description)+'</textarea></div>'+

					'<div><label>Text Align</label>'+
					'<div class="cff-radio-group-ctrl">'+
					'<label tabindex="0"><input type="radio" name="fTextAlign" value="default" '+(me.textalign == 'default' ? 'checked' : '')+'><span>Default</span></label>'+
					'<label tabindex="0"><input type="radio" name="fTextAlign" value="left" '+(me.textalign == 'left' ? 'checked' : '')+'><span>Left</span></label>'+
					'<label tabindex="0"><input type="radio" name="fTextAlign" value="center" '+(me.textalign == 'center' ? 'checked' : '')+'><span>Center</span></label>'+
					'<label tabindex="0"><input type="radio" name="fTextAlign" value="right" '+(me.textalign == 'right' ? 'checked' : '')+'><span>Right</span></label></div></div>'+

					'<div style="margin-top:10px;display:flex; gap:10px;align-items:center;"><label for="fHeaderColor" style="display:inline-block;padding:0px;margin:0px;">Text Color</label> <input type="text" data-coloris class="cff-coloris small" id="fHeaderColor" name="fHeaderColor" '+( me.headertextcolor !== '' ?  'value="'+cff_esc_attr( me.headertextcolor )+'"' : '')+'></div>'+
					/* General Settings */
					'<hr style="margin-top:10px;" />'+
					'<h3>Form Settings</h3>'+
					'<div><label for="fLayout">Label Placement</label><select name="fLayout" id="fLayout" class="large">'+layout+'</select></div>'+
					'<div><label for="fDirection">Direction</label><select name="fDirection" id="fDirection" class="large"><option value="ltr" '+(me.direction == 'ltr' ? 'SELECTED' : '')+'>LTR</option><option value="rtl" '+(me.direction == 'rtl' ? 'SELECTED' : '')+'>RTL</option></select></div>'+
					'<div><label for="fLoadingAnimation"><input type="checkbox" name="fLoadingAnimation" id="fLoadingAnimation" '+( ( me.loading_animation ) ? 'CHECKED' : '' )+' /> Display loading form animation</label></div><div><label><input type="checkbox" name="fAutocomplete" id="fAutocomplete" '+( ( me.autocomplete ) ? 'CHECKED' : '' )+' /> Enable autocompletion</label></div><div><label><input type="checkbox" name="fPersistence" id="fPersistence" '+( ( me.persistence ) ? 'CHECKED' : '' )+' /> Enable the browser\'s persistence (the data are stored locally on browser)</label></div>';

					if(typeof $.fbuilder.controls[ 'fCalculated' ] != 'undefined')
					{
						str += '<hr />';
						str += '<div><label><input type="checkbox" name="fEvalEquations" id="fEvalEquations" '+( ( me.evalequations ) ? 'CHECKED' : '' )+' /> Dynamically evaluate the equations associated with the calculated fields</label></div>';
						str += '<div><label><input type="checkbox" name="fEvalEquationsDelay" id="fEvalEquationsDelay" '+( ( me.evalequations_delay ) ? 'CHECKED' : '' )+' /> Delay the equations evaluation (evaluate the equations after rendering the form)</label></div>';

						str += '<div class="groupBox"><label><input type="radio" name="fEvalEquationsEvent" name="fEvalEquationsEvent" value="1" '+( ( me.evalequationsevent == 1 ) ? 'CHECKED' : '' )+' /> Eval the equations in the onchange events</label><label><input type="radio" name="fEvalEquationsEvent" name="fEvalEquationsEvent" value="2" '+( ( 'undefined' == typeof me.evalequationsevent || me.evalequationsevent == 2 ) ? 'CHECKED' : '' )+' /> Eval the equations in the onchange and keyup events</label></div>';
						str += '<hr />';
					}

					str += '<div><label for="fTemplate">Form Template</label><select name="fTemplate" id="fTemplate" class="large">'+template+'</select></div><div style="text-align:center;padding:10px 0;"><span id="fTemplateThumbnail">'+thumbnail+'</span><div></div><span  id="fTemplateDescription">'+cff_sanitize(description, true)+'</span></div>'+
                    '<div><label><input type="checkbox" name="fAnimateForm" id="fAnimateForm" '+( ( me.animate_form ) ? 'CHECKED' : '' )+' /> Animate page breaks in multipage forms, and dependencies</label></div>'+
                    '<div><label for="fAnimationEffect">Animation effect</label><select name="fAnimationEffect" id="fAnimationEffect" class="large">'+
					'<option value="fade" '+( (me.animation_effect == 'fade') ? 'SELECTED' : '' )+'>Fade</option>'+
					'<option value="slide" '+( (me.animation_effect == 'slide') ? 'SELECTED' : '' )+'>Slide</option>'+
					'</select></div>';

					str += '<!-- Embed Basic Extra --></div>'+
						'<div class="cff-field-settings-tab-body-advanced">' +
						$.fbuilder['showAdvancedSettings']( this ) +
						'<div class="cff-editor-container" style="padding-top:10px;"><div style="display:flex;flex-direction:row;align-items:end;gap:5px;padding-right:5px;"><label for="fCustomStyles" style="flex-grow:1;"><div class="cff-editor-extend-shrink" title="Fullscreen"></div>Customize Form Design<br><i>(Enter the CSS rules. <a href="http://cff.dwbooster.com/faq#q82" target="_blank">More information</a>)</i></label><input type="button" class="button cff-ai-assistant" value="AI" onclick="if(\'cff_ai_assistant_open\' in window) cff_ai_assistant_open(\'css\');"><input type="button" id="cff-css-preview" class="button button-primary" value="Preview" onclick="fbuilderjQuery.fbuilder.preview( this );" title="Preview"><input type="button" id="cff-fullscreen-shrink" class="button button-secondary" value="&#10006;" title="Shrink"></div><div></iv><textarea id="fCustomStyles" style="width:100%;height:150px;">'+cff_esc_attr(me.customstyles)+'</textarea></div>'+
						'</div>'+
					'</div>';

					return str;
				}
			}
		);

		var theForm = new fform();
		$("#fieldlist").sortable(
			{
				'connectWith': '.ui-sortable',
				'delay': 500,
				'distance': 5,
				'items': '.fields',
				'placeholder': 'ui-state-highlight',
				'tolerance': 'pointer', //'intersect', 'pointer',
				'update': function( event, ui )
				{
					if (ui.item.hasClass("fPageBreak") && ui.item.closest(".fieldscontainer").length)  {
						return;
					}

                    var index = ui.item.index('#fieldlist>div');
                    if(0<=index)
                    {
                        if(ui.item.hasClass('cff-button-drag')) // It is a new control
                        {
                            ui.item = $('.'+window['cff_form'].fBuild.addItem(ui.item.data('control'), -3).name);
                        }
                        var i, h = items.length;
                        for( i = 0; i < h; i++ )
                        {
                            if( ui.item.hasClass(items[i].name)) break;
                        }

                        if( index )
                        {
                            var prev = $('#fieldlist>div:eq('+(index-1)+')');
                            for( var j = 0; j < h; j++ )
                            {
                                if( prev.hasClass(items[j].name) )
                                {
                                    index = (i<=j) ? j : ++j;
                                    break;
                                }
                            }
                        }

                        items.splice( index, 0,  items.splice( i, 1 )[ 0 ] );
                        $.fbuilder.reloadItems();
                        $('.'+/((fieldname)|(separator))\d+/.exec(ui.item.attr('class'))[0]).trigger('click');
                    }
                    else
                    {
                        // remove
                        try
                        {
                            var i, h = items.length;
                            for( i = 0; i < h; i++ ) if( ui.item.hasClass(items[i].name)) break;
                            items = items.concat( items.splice( i, 1 ) );
                        }
                        catch(err){}
                    }
				}
			}
		);

		$('#tabs').tabs(
			{
				activate: function(event, ui)
					{
						switch( $(this).tabs( "option", "active" ) )
						{
							case 0:
								$(".fform").removeClass("ui-selected");
							break;
							case 1:
								$(".fform").removeClass("ui-selected");
								if (selected < 0)
								{
								   $('#tabs-2').html('<b>No Field Selected</b><br />Please click on a field in the form preview on the right to change its properties.');
								}
							break;
							case 2:
								$(".fields").removeClass("ui-selected");
								$(".fform").addClass("ui-selected");
								$.fbuilder.editForm();
							break;
						}
					}
			}
		);

		// Returns true if `itemName` lives inside a Repeater container.
		$.fbuilder.inRepeater = function(itemName) {
			return !!(itemName && inRepeaterNames[itemName]);
		};

		// Returns true if `itemName` is in a different Repeater than `refName` (or refName is top-level).
		$.fbuilder.inOtherRepeater = function(itemName, refName) {
			var cRep = inRepeaterNames[itemName];
			return cRep !== undefined && cRep !== inRepeaterNames[refName];
		};

	    var ffunct = {
            getSelected: function() {
                return selected;
            },
	        getFieldsIndex: function()
			{
			   return fieldsIndex;
		    },
		    getItems: function()
			{
			   return items;
		    },
            getLastFieldNameNumber: function() {
                let n = 0;
                for (var i in fieldsIndex) if (/fieldname/.test(i)) n = Math.max(parseInt(i.replace(/fieldname/g, "")), n);
                return n;
            },
		    addItem: function(id, _selected, position)
			{
			    var obj = new $.fbuilder.controls[id](),
					fBuild = this,
					n = this.getLastFieldNameNumber()+1;

                if (!position) selected = _selected || selected;
				obj = $.extend(true, {}, obj);
                obj.init();

				obj.fBuild = fBuild;
			    $.extend(obj,{name:"fieldname"+n});

                function insertField(index) {
                    items.splice(index, 0, obj);
                    for (var i = index; i < items.length; i++) fieldsIndex[items[i].name] = i;
                }

                if (position) {
                    var container, siblings;
                    if (position.parent) {
                        container = items[fieldsIndex[position.parent]];
                        if (!container || !Array.isArray(container.fields) || typeof container.addItem !== 'function') return;
                        siblings = container.fields;
                    } else {
                        siblings = items.filter(function (item) { return item.parent === ''; })
                            .map(function (item) { return item.name; });
                    }

                    var offset = position.after ? siblings.indexOf(position.after) + 1 : 0;
                    if ((position.after && !offset) || siblings[offset] !== position.before) return;
                    if (container && container.acceptedChild && !container.acceptedChild(obj.ftype)) return;

                    // A container's child order can differ from the order of the fields in the form.
                    if (container && position.after) selected = fieldsIndex[position.after] + 1;
                    else if (position.before) selected = fieldsIndex[position.before];
                    else selected = container ? fieldsIndex[container.name] + 1 : items.length;
                    insertField(selected);
                    if (container) container.addItem(obj.name, position.after, position.before);
                } else if( selected >= 0 )
                {
                    function addFieldToForm() {
                        insertField((selected) * 1 + 1);
                    }

					if( typeof items[ selected ][ 'addItem' ] != 'undefined' )
					{
						if (!('acceptedChild' in items[selected]) || items[selected].acceptedChild(obj.ftype)) {
							addFieldToForm();
							obj.name[ 'parent' ] = items[ selected ][ 'name' ];
							items[ selected ][ 'addItem' ]( obj.name );
						} else if( items[ selected ][ 'parent' ] === '') {
							addFieldToForm();
							selected++;
						} else {
							return;
						}
					}
					else
					{
						// get the parent
						if( items[ selected ][ 'parent' ] !== '' )
						{
							let parent = items[fieldsIndex[items[selected]['parent']]];
							if (!('acceptedChild' in parent) || parent.acceptedChild(obj.ftype)) {
								addFieldToForm();
								parent['addItem'](obj.name, items[selected]['name']);
								selected++;
							} else {
								return;
							}
						} else {
							addFieldToForm();
							selected++;
						}
					}
				}
                else
                {
                    selected = items.length;
                    items[selected] = obj;
                }
				$.fbuilder.reloadItems();
                $(document).trigger('cff-item-added', obj);
				return obj;
		    },
		    saveData:function(f)
			{
				try{
					var itemsStringified   = JSON.stringify( items ),
						theFormStringified = JSON.stringify( theForm ),
						errorTxt = 'The entered data includes invalid characters. Please, if you are copying and pasting from another platform, be sure the data not include invalid characters.',
						str;

					if( typeof global_varible_save_data != 'undefined' )
					{
						// If the global_varible_save_data exists clear the form-builder-error-messages
						// And register the form has been edited.
						$( '.form-builder-error-messages' ).html( '' );
						$.fbuilder['formWasModified'] = true;
					}
					else
					{
						setTimeout(function(){ global_varible_save_data = true; }, 1000);
					}

					try{
						if( JSON.parse( itemsStringified ) != null && JSON.parse( theFormStringified ) != null )
						{
							str = "["+ itemsStringified +",["+ theFormStringified +"]]";
							$( "#"+f ).val( str );
							$(document).trigger('cff-builder-data-updated');
						}
						else
						{
							$.fbuilder[ 'showErrorMssg' ]( errorTxt );
						}
					}
					catch( err )
					{
						$.fbuilder[ 'showErrorMssg' ]( errorTxt );
					}
				}catch( err ){}
		    },
		    loadData:function(form_structure, available_templates)
			{
				var structure,
					templates = null,
					fBuild = this,
					success = true;

				try{
					structure =  JSON.parse( $("#"+form_structure).val() );
				}
				catch(err)
				{
					success = false;
					structure = [];
					if(typeof console != 'undefined') console.log(err);
				}

			    try {
					 if( typeof available_templates != 'undefined' ) templates = JSON.parse( $("#"+available_templates).val() );
				} catch(err) {
					success = false;
					templates = null;
					if(typeof console != 'undefined') console.log(err);
				}

				try {
					if ( structure )
					{
						$.fbuilder.defineGeneralEvents();
						if (structure.length==2)
						{
							items = [];
							for (var i=0;i<structure[0].length;i++)
							{
							   var obj = new $.fbuilder.controls[structure[0][i].ftype]();
							   obj = $.extend( true, {}, obj, structure[0][i] );
							   obj.fBuild = fBuild;
							   items[items.length] = obj;
							}
							theForm = (typeof theForm != 'undefined' ) ? theForm : new fform();
							theForm = $.extend(true, {}, theForm, structure[1][0]);
							$.fbuilder.reloadItems();
						}
					}
				} catch(err) {
					success = false;
					throw err;
				}

				if( templates )
				{
					$.fbuilder.showSettings.formTemplateDic = templates;
				}

				return success;
		    },
		    removeItem: $.fbuilder[ 'removeItem' ],
		    editItem:   $.fbuilder[ 'editItem' ]
	    }

	    this.fBuild = ffunct;

		// Adjust form builder height on desktop and events to prevent conflicts with page scroll.
        if (!document.querySelector('[data-cff-workspace]') && (768 <= window.innerWidth || 768 <= screen.width)) {
            const TARGET_TOP = 45;
            const ESCAPE_THRESHOLD = 320;
            const POSITION_TOLERANCE = 5; // Tolerance to consider it's in position

            let metaboxFormStructure = $('#metabox_form_structure'),
                toResizeElements = $('.form-builder .dashboardColumn, .form-builder .ctrlsColumn #tabs'),
                scrollingElements = $('.form-builder .dashboardColumn, .form-builder .ctrlsColumn #tabs-1, .form-builder .ctrlsColumn #tabs-2, .form-builder .ctrlsColumn #tabs-3');

            let escapeAccumulator = 0;

            let snapToPosition = function () {
                const rect = metaboxFormStructure[0].getBoundingClientRect();
                const targetScrollY = window.scrollY + (rect.top - TARGET_TOP);
                window.scrollTo({ top: targetScrollY, behavior: 'auto' });
                escapeAccumulator = 0;
            };
            window['cpcff_snapToPosition'] = snapToPosition; // Used to positioning from the outside.
            let inViewport = function () {
                setTimeout(function () {
                    let rect = metaboxFormStructure[0].getBoundingClientRect();
                    let inViewport = 33 <= rect.top && rect.bottom <= window.innerHeight;
                    metaboxFormStructure.toggleClass('in-viewport', inViewport);
                }, 100);
            };

            let updateFormBuilderHeight = function () {
                let toSubtract = 45;
                toSubtract += metaboxFormStructure.find('.form-builder-error-messages').outerHeight() || 0;
                toSubtract += metaboxFormStructure.find('.cff-highlight-message').outerHeight() || 0;
                toSubtract += metaboxFormStructure.children('.hndle').outerHeight() || 0;
                toSubtract += parseInt(metaboxFormStructure.children('.inside').css('padding-top'), 10) || 0;
                toSubtract += parseInt(metaboxFormStructure.children('.inside').css('padding-bottom'), 10) || 0;
                toSubtract += $('#wpadminbar').outerHeight() || 0;
                toResizeElements.outerHeight(window.innerHeight - toSubtract);
                inViewport();
            };

            updateFormBuilderHeight();
            $(window).on('resize', updateFormBuilderHeight);
            $.fbuilder.lockToBuilder = snapToPosition;

            window.addEventListener('scroll', inViewport);

            // Page-level scroll
            window.addEventListener('wheel', function (e) {
                const rect = metaboxFormStructure[0].getBoundingClientRect();
                const scrollingDown = e.deltaY > 0;

                // If scrolling down and top > 45: immediate SNAP
                if (scrollingDown && rect.top > TARGET_TOP + POSITION_TOLERANCE) {
                    e.preventDefault();
                    snapToPosition();
                    return;
                }

                // If scrolling up and top < 45: immediate SNAP
                if (!scrollingDown && rect.top < TARGET_TOP - POSITION_TOLERANCE && rect.top > 0) {
                    e.preventDefault();
                    snapToPosition();
                    return;
                }

                // If already in position (top ≈ 45), create resistance to exit
                if (Math.abs(rect.top - TARGET_TOP) < 10) {
                    escapeAccumulator += Math.abs(e.deltaY);
                    if (escapeAccumulator < ESCAPE_THRESHOLD) {
                        e.preventDefault();
                    } else {
                        escapeAccumulator = 0;
                    }
                }

            }, { passive: false });

            // Scroll within internal elements
            scrollingElements.each(function () {
                let internalEscapeAccumulator = 0;

                this.addEventListener('wheel', function (e) {
                    const el = this;
                    const rect = metaboxFormStructure[0].getBoundingClientRect();
                    const scrollingUp = e.deltaY < 0;
                    const isInPosition = Math.abs(rect.top - TARGET_TOP) < POSITION_TOLERANCE;

                    // ONLY if NOT in position, snap
                    if (!isInPosition && ! metaboxFormStructure.hasClass('fullscreen')) {
                        if ((scrollingUp && rect.top < TARGET_TOP) || (!scrollingUp && rect.top > TARGET_TOP)) {
                            e.preventDefault();
                            e.stopPropagation();
                            snapToPosition();
                            return;
                        }
                    }

                    // If ALREADY in position, allow normal internal scroll
                    // Only create resistance at the limits
                    const atTop = el.scrollTop <= 1;
                    const atBottom = el.scrollHeight - el.clientHeight - el.scrollTop <= 1;

                    if ((scrollingUp && atTop) || (!scrollingUp && atBottom)) {
                        internalEscapeAccumulator += Math.abs(e.deltaY);

                        if (internalEscapeAccumulator < ESCAPE_THRESHOLD) {
                            e.preventDefault();
                            e.stopPropagation();
                        }
                    } else {
                        internalEscapeAccumulator = 0;
                        e.stopPropagation();
                    }

                }, { passive: false });
            });
        }
	    return this;
	};

    $.fbuilder[ 'showSettings' ] = {
		sizeList:new Array({id:"small",name:"Small"},{id:"medium",name:"Medium"},{id:"large",name:"Large"}),
		layoutList:new Array({id:"one_column",name:"One Column"},{id:"two_column",name:"Two Column"},{id:"three_column",name:"Three Column"},{id:"side_by_side",name:"Side by Side"}),
		formlayoutList:new Array({id:"top_aligned",name:"Top Aligned"},{id:"left_aligned",name:"Left Aligned"},{id:"right_aligned",name:"Right Aligned"}),
		formTemplateDic: {}, // Form Template dictionary
        showFieldType: function( v )
        {
            return '<label><b>Field Type: '+$.fbuilder[ 'getNameByIdFromType' ]( v )+'</b></label>';
        },
		showTitle: function(v, l)
		{
			l = l || 'default';
			return '<label for="sTitle">Field Label</label><textarea class="large" name="sTitle" id="sTitle">'+cff_esc_attr(v)+'</textarea>'+
					'<div><label>Label Placement</label>'+
					'<div class="cff-radio-group-ctrl">'+
					'<label tabindex="0"><input type="radio" name="sFieldLayout" value="default" '+(l == 'default' ? 'checked' : '')+'><span>Default</span></label>'+
					'<label tabindex="0"><input type="radio" name="sFieldLayout" value="top_aligned" '+(l == 'top_aligned' ? 'checked' : '')+'><span>Top</span></label>'+
					'<label tabindex="0"><input type="radio" name="sFieldLayout" value="left_aligned" '+(l == 'left_aligned' ? 'checked' : '')+'><span>Left</span></label>'+
					'<label tabindex="0"><input type="radio" name="sFieldLayout" value="right_aligned" '+(l == 'right_aligned' ? 'checked' : '')+'><span>Right</span></label></div></div>';
		},
		showShortLabel: function( v )
		{
			return '<div><label for="sShortlabel">Short label (optional) [<a class="helpfbuilder" text="The short label is used at title for the column when exporting the form data to CSV files.\n\nIf the short label is empty then, the field label will be used for the CSV file.">help?</a>] :</label><input type="text" class="large" name="sShortlabel" id="sShortlabel" value="'+cff_esc_attr(v)+'" /></div>';
		},
		showName: function( v )
		{
			return '<div><label for="sNametag">Field name, tag for the message:</label><input type="text" readonly="readonly" class="large" name="sNametag" id="sNametag" value="&lt;%'+cff_esc_attr(v)+'%&gt;" />'+
				   '<input style="display:none" readonly="readonly" class="large" name="sName" aria-label="Field name" id="sName" value="'+cff_esc_attr(v)+'" /></div>';
		},
		showPredefined: function(v,c)
		{
			return '<div><label for="sPredefined">Predefined Value</label><textarea class="large" name="sPredefined" id="sPredefined">'+cff_esc_attr(v)+'</textarea><br />'+
			'<i>It is possible to use:<br>'+
			'* <b>A value</b><br>'+
			'* <b>Another field</b> in the form as predefined value. Ex: fieldname1<br>'+
			'* A <b>URL parameter</b>. Ex: url.param_name<br>'+
			'* Or a global <b>JS variable</b>. Ex: var.variable_name</i>'+
			'<label><input type="checkbox" name="sPredefinedClick" id="sPredefinedClick" '+((c)?"checked":"")+' value="1" > Use predefined value as placeholder.</label></div>';
		},
		showEqualTo: function(v,name)
		{
			return '<div><label for="sEqualTo">Equal to [<a class="helpfbuilder" text="Use this field to create password confirmation field or email confirmation fields.\n\nSpecify this setting ONLY into the confirmation field, not in the original field.">help?</a>]</label><select class="equalTo" name="sEqualTo" id="sEqualTo" dvalue="'+cff_esc_attr(v)+'" dname="'+cff_esc_attr(name)+'"></select></div>';
		},
		showAutocomplete: function(v)
		{
            var options = '', values = ['off', 'on', 'name', 'honorific-prefix', 'given-name', 'additional-name', 'family-name', 'honorific-suffix', 'nickname', 'email', 'username', 'new-password', 'current-password', 'one-time-code', 'organization-title', 'organization', 'street-address', 'address-line1', 'address-line2', 'address-line3', 'address-level4', 'address-level3', 'address-level2', 'address-level1', 'country', 'country-name', 'postal-code', 'cc-name', 'cc-given-name', 'cc-additional-name', 'cc-family-name', 'cc-number', 'cc-exp', 'cc-exp-month', 'cc-exp-year', 'cc-csc', 'cc-type', 'transaction-currency', 'transaction-amount', 'language', 'bday', 'bday-day', 'bday-month', 'bday-year', 'sex', 'tel', 'tel-country-code', 'tel-national', 'tel-area-code', 'tel-local', 'tel-extension', 'impp', 'url', 'photo'];

            for(var i = 0, h = values.length; i<h; i++)
            {
                options += '<option value="'+cff_esc_attr(values[i])+'" '+(values[i] == v ? 'SELECTED' : '')+'>'+cff_esc_attr(values[i])+'</option>';
            }
			return '<div><label for="sAutocomplete">Autocomplete</label>'+
            '<select class="large" name="sAutocomplete" id="sAutocomplete">'+options+'</select><br><i>The field attribute takes precedence over the form settings.</i></div>';
		},
		showRequired: function(v)
		{
			return '<label><input type="checkbox" name="sRequired" id="sRequired" '+((v)?"checked":"")+'>Required</label>';
		},
		showExclude: function(v)
		{
			return '<label><input type="checkbox" name="sExclude" id="sExclude" '+((v)?"checked":"")+'>Exclude from submission</label>';
		},
		showAcceptHTML: function(v)
		{
			return '<label><input type="checkbox" name="sAccept_HTML" id="sAccept_HTML" '+((v)?"checked":"")+'>Accept submitting HTML as field value</label>';
		},
		showSelect2: function(v)
		{
			return '<label><input type="checkbox" name="sSelect2" id="sSelect2" '+((v)?"checked":"")+'>Include a search box (Experimental)</label>';
		},
		showReadonly: function(v)
		{
			return '<label><input type="checkbox" name="sReadonly" id="sReadonly" '+((v)?"checked":"")+'>Read Only</label>';
		},
		showNextPage: function(v, toShow)
		{
			toShow = toShow || false;
			return '<label style="display:'+(toShow ? 'block' : 'none')+'"><input type="checkbox" id="sNextPage" name="sNextPage" ' + (v ? 'CHECKED' : '') + '> Auto-advance to next page in multi-page form on selection</label>';
		},
		showNumberpad: function(v)
		{
			return '<label><input type="checkbox" name="sNumberpad" id="sNumberpad" '+((v)?"checked":"")+'>Forcing numberpad on mobiles</label>';
		},
		showSize: function(v)
		{
			var str = '<div class="cff-radio-group-ctrl">';
			for (var i=0;i<this.sizeList.length;i++)
			{
				str += '<label tabindex="0"><input type="radio" name="sSize" value="'+cff_esc_attr(this.sizeList[i].id)+'" '+( this.sizeList[i].id==v ? 'checked' : '')+'><span>'+cff_esc_attr(this.sizeList[i].name)+'</span></label>';
			}
			str += '</div>'
			return '<label>Field Size</label>'+str;
		},
		showLayout: function(v)
		{
			var str = "";
			for (var i=0;i<this.layoutList.length;i++)
			{
				str += '<option value="'+cff_esc_attr(this.layoutList[i].id)+'" '+((this.layoutList[i].id==v)?"selected":"")+'>'+cff_esc_attr(this.layoutList[i].name)+'</option>';
			}
			return '<label for="sLayout">Field Layout</label><select name="sLayout" id="sLayout">'+str+'</select>';
		},
		showUserhelp: function(v,c,i)
		{
			return '<label for="sUserhelp">Instructions for User</label><textarea class="large" name="sUserhelp" id="sUserhelp">'+cff_esc_attr(v)+'</textarea><label class="column"><input type="checkbox" name="sUserhelpTooltip" id="sUserhelpTooltip" '+((c)?"checked":"")+' value="1" > Show as floating tooltip&nbsp;&nbsp;</label><label class="column"><input type="checkbox" name="sTooltipIcon" id="sTooltipIcon" '+((i)?"checked":"")+' value="1" > Display on icon</label><div class="clearer"></div>';
		},
		showAudioTutorial: function(a)
		{
			return (typeof a != 'undefined' ? '<label for="sAudioSrc">Audio Tutorial</label>'+
			'<div><input type="text" style="width:70%;" name="sAudioSrc" id="sAudioSrc" value="'+cff_esc_attr(a)+'"><input id="sSelectAudioBtn" type="button" value="Browse" style="width:28%;" class="button-secondary" /></div>' : '');
		},
		showAIAssistant: function(ai)
		{
			return (typeof ai != 'undefined' ?
                '<label for="sAiAssistant"><input type="checkbox" name="sAiAssistant" id="sAiAssistant" ' + (ai ? 'CHECKED' : '') +'> Activate AI Assistant <span class="cff-ai-assistant-icon"></span> <a class="helpfbuilder dep video" href="https://www.youtube.com/embed/K1A902TqwCc?list=PLY-AOoHciOKgZQsqWfkQlHJ21sm3qPF9X" target="_blank">&#9654; help?</a></label>'+
				"<div><i>Adds in-browser AI support to the form. It helps users fill field.</i></div>" :
				''
			);
		},
		showCsslayout: function(v)
		{
			return '<div><label for="sCsslayout">Add Css Layout Keywords</label><input type="text" class="large" name="sCsslayout" id="sCsslayout" value="'+cff_esc_attr(v)+'" /></div>';
		}
	};

    $.fbuilder['isCSSColorRule'] = function (rule) {
        let css_color_rules = ['color','background-color','border-color','border-top-color','border-right-color','border-bottom-color','border-left-color','outline-color','text-decoration-color','text-emphasis-color','column-rule-color','caret-color','accent-color','scrollbar-color','border-block-color','border-block-start-color','border-block-end-color','border-inline-color','border-inline-start-color','border-inline-end-color','flood-color','lighting-color','stop-color'];

        rule = String(rule).toLowerCase().trim();
        return css_color_rules.indexOf(rule) !== -1;
    };

	// ============================================================
	// Visual design controls system
	// Each control is a typed UI element that writes a CSS rule
	// internally. The user never sees the CSS property name or value.
	// ============================================================

	$.fbuilder['designControls'] = {
		text_color:      { label: 'Text color',        type: 'color',          css: 'color' },
		bg_color:        { label: 'Background color',  type: 'color',          css: 'background-color' },
		border_color:    { label: 'Border color',      type: 'color',          css: 'border-color' },
		border_width:    { label: 'Border width',      type: 'length',         css: 'border-width' },
		border_radius:   { label: 'Border radius',     type: 'length',         css: 'border-radius' },
		border_style:    { label: 'Border style',      type: 'border-style',   css: 'border-style' },
		font_family:     { label: 'Font family',       type: 'font-family',    css: 'font-family' },
		font_size:       { label: 'Font size',         type: 'length',         css: 'font-size' },
		font_weight:     { label: 'Font weight',       type: 'font-weight',    css: 'font-weight' },
		text_align:      { label: 'Text align',        type: 'text-align',     css: 'text-align' },
		text_transform:  { label: 'Text transform',    type: 'text-transform', css: 'text-transform' },
		padding_top:     { label: 'Padding top',       type: 'length',         css: 'padding-top' },
		padding_right:   { label: 'Padding right',     type: 'length',         css: 'padding-right' },
		padding_bottom:  { label: 'Padding bottom',    type: 'length',         css: 'padding-bottom' },
		padding_left:    { label: 'Padding left',      type: 'length',         css: 'padding-left' },
		margin_top:      { label: 'Margin top',        type: 'length',         css: 'margin-top' },
		margin_right:    { label: 'Margin right',      type: 'length',         css: 'margin-right' },
		margin_bottom:   { label: 'Margin bottom',     type: 'length',         css: 'margin-bottom' },
		margin_left:     { label: 'Margin left',       type: 'length',         css: 'margin-left' },
		width:           { label: 'Width',             type: 'length',         css: 'width' },
		min_height:      { label: 'Min height',        type: 'length',         css: 'min-height' }
	};

	// Shared group definitions to avoid repetition across components.
	const CFF_G_BG       = [{ name: 'Background', controls: ['bg_color'] }];
	const CFF_G_BORDER  = [{ name: 'Border',     controls: ['border_color','border_width','border_radius','border_style'] }];
	const CFF_G_SPACING = [{ name: 'Spacing',    controls: ['padding_top','padding_right','padding_bottom','padding_left','margin_top','margin_right','margin_bottom','margin_left'] }];
	const CFF_G_SIZING2 = [{ name: 'Sizing',     controls: ['width','min_height'] }];

	$.fbuilder['componentControls'] = {
		container: { groups: [ ...CFF_G_BG, ...CFF_G_BORDER, ...CFF_G_SPACING, ...CFF_G_SIZING2 ] },
		label:     { groups: [
			{ name: 'Typography', controls: ['text_color','font_family','font_size','font_weight','text_align','text_transform'] },
			...CFF_G_BG, ...CFF_G_BORDER, ...CFF_G_SPACING,
			{ name: 'Sizing', controls: ['width'] }
		] },
		input:     { groups: [
			{ name: 'Typography', controls: ['text_color','font_family','font_size','font_weight'] },
			...CFF_G_BG, ...CFF_G_BORDER, ...CFF_G_SPACING,
			{ name: 'Sizing', controls: ['width'] }
		] },
		help: { groups: [
			{ name: 'Typography', controls: ['text_color','font_size'] },
			{ name: 'Spacing',    controls: ['margin_top','margin_right','margin_bottom','margin_left'] }
		] },

		header:        { groups: [ ...CFF_G_BG, ...CFF_G_BORDER, ...CFF_G_SPACING ] },
		title:         { groups: [
			{ name: 'Typography', controls: ['text_color','font_family','font_size','font_weight','text_align','text_transform'] },
			...CFF_G_BG, ...CFF_G_BORDER, ...CFF_G_SPACING
		] },
		description:   { groups: [
			{ name: 'Typography', controls: ['text_color','font_family','font_size','font_weight','text_align','text_transform'] },
			...CFF_G_BG, ...CFF_G_BORDER, ...CFF_G_SPACING
		] },
		form:          { groups: [ ...CFF_G_BG, ...CFF_G_BORDER, ...CFF_G_SPACING ] },
		buttons:       { groups: [
			{ name: 'Typography', controls: ['text_color','font_family','font_size','font_weight','text_align','text_transform'] },
			...CFF_G_BG, ...CFF_G_BORDER, ...CFF_G_SPACING
		] },
		buttons_hover: { groups: [
			{ name: 'Typography', controls: ['text_color','font_family','font_size','font_weight','text_align','text_transform'] },
			...CFF_G_BG, ...CFF_G_BORDER, ...CFF_G_SPACING
		] },
		required_field_asterisk: { groups: [
			{ name: 'Typography', controls: ['text_color','font_size','font_weight'] }
		] },
		tooltips_icons: { groups: [ ...CFF_G_BG, ...CFF_G_BORDER ] },
		tooltips: { groups: [
			{ name: 'Typography', controls: ['text_color','font_family','font_size','font_weight'] },
			...CFF_G_BG, ...CFF_G_BORDER
		] },
		thanks_popup: { groups: [
			{ name: 'Typography', controls: ['text_color','font_family','font_size','font_weight','text_align'] },
			...CFF_G_BG, ...CFF_G_BORDER, ...CFF_G_SPACING
		] },
		close_thanks_popup: { groups: [
			{ name: 'Typography', controls: ['text_color','font_size'] }
		] },
		error_popup: { groups: [
			{ name: 'Typography', controls: ['text_color','font_family','font_size','font_weight'] },
			...CFF_G_BG, ...CFF_G_BORDER, ...CFF_G_SPACING
		] },
		close_error_popup: { groups: [
			{ name: 'Typography', controls: ['text_color','font_size'] }
		] },
		error_bubble: { groups: [
			{ name: 'Typography', controls: ['text_color','font_family','font_size'] },
			...CFF_G_BG, ...CFF_G_BORDER
		] },
		error_bubble_arrow: { groups: [
			{ name: 'Border',     controls: ['border_color'] }
		] },

		_default: { groups: [ ...CFF_G_BG, ...CFF_G_BORDER, ...CFF_G_SPACING, ...CFF_G_SIZING2 ] }
	};

	$.fbuilder['getComponentControls'] = function( componentKey ) {
		return $.fbuilder['componentControls'][ componentKey ] || $.fbuilder['componentControls']['_default'];
	};

	$.fbuilder['renderDesignControl'] = function( componentKey, controlKey, value ) {
		let def = $.fbuilder['designControls'][ controlKey ];
		if ( ! def ) return '';

		let controlId = 'cff-control-' + componentKey + '-' + controlKey,
			nameAttr  = componentKey + '[' + controlKey + ']',
			valueSafe = cff_esc_attr( value || '' ),
			compAttr  = 'data-cff-component="' + cff_esc_attr( componentKey ) + '"',
			ctrlAttr  = 'data-cff-control="'  + cff_esc_attr( controlKey  ) + '"',
			cssAttr   = 'data-cff-css="'      + cff_esc_attr( def.css     ) + '"',
			labelHtml = '<label for="' + controlId + '">' + cff_sanitize( def.label, true ) + '</label>';

		// Button group helper (used by text-align, text-transform, border-style).
		function buttonGroup( opts ) {
			return '<div class="cff-design-control">' + labelHtml +
				'<div class="cff-design-control__button-group" role="group">' +
				opts.map( function( o ){
					return '<button type="button" class="button cff-design-button-group__btn' + ( o[0] === value ? ' button-primary' : '' ) + '" ' +
						compAttr + ' ' + ctrlAttr + ' ' + cssAttr + ' ' +
						'data-cff-value="' + o[0] + '" data-cff-role="bg-btn" title="' + o[0] + '">' + o[1] + '</button>';
				}).join('') +
				'</div></div>';
		}

		switch ( def.type ) {
			case 'color':
				return '<div class="cff-design-control">' + labelHtml +
					'<input type="text" id="' + controlId + '" name="' + nameAttr + '" ' +
					compAttr + ' ' + ctrlAttr + ' ' + cssAttr + ' ' +
					'class="cff-coloris" value="' + valueSafe + '" autocomplete="off"></div>';

			case 'length': {
				let m = String( value || '' ).match( /^(-?\d*\.?\d+)(px|rem|em|%|vw|vh|pt)?$/ ),
					num  = m ? m[1] : '',
					unit = m ? ( m[2] || 'px' ) : 'px',
					units = ['px','rem','em','%','vw','vh','pt'];
				return '<div class="cff-design-control cff-design-control--length">' + labelHtml +
					'<div class="cff-design-control__input-group">' +
					'<input type="number" id="' + controlId + '" name="' + nameAttr + '_num" ' +
					compAttr + ' ' + ctrlAttr + ' ' + cssAttr + ' data-cff-role="num" ' +
					'class="small" step="0.01" value="' + cff_esc_attr( num ) + '">' +
					// Unit select has no data-cff-control so updateAdvancedSettings ignores it and looks it up by DOM.
					'<select name="' + nameAttr + '_unit" ' + compAttr + ' ' + cssAttr + ' data-cff-role="unit" class="small">' +
					units.map( function( u ){ return '<option value="' + u + '"' + ( u === unit ? ' selected' : '' ) + '>' + u + '</option>'; } ).join('') +
					'</select></div></div>';
			}

			case 'font-family': {
				let fonts = ['inherit','Arial','Helvetica','Times New Roman','Georgia','Verdana','Tahoma','Trebuchet MS','Courier New','system-ui','sans-serif','serif','monospace'];
				return '<div class="cff-design-control">' + labelHtml +
					'<select id="' + controlId + '" name="' + nameAttr + '" ' +
					compAttr + ' ' + ctrlAttr + ' ' + cssAttr + '>' +
					fonts.map( function( f ){ return '<option value="' + cff_esc_attr( f ) + '"' + ( f === value ? ' selected' : '' ) + '>' + cff_esc_attr( f ) + '</option>'; } ).join('') +
					'</select></div>';
			}

			case 'font-weight': {
				let weights = ['normal','bold','100','200','300','400','500','600','700','800','900'];
				return '<div class="cff-design-control">' + labelHtml +
					'<select id="' + controlId + '" name="' + nameAttr + '" ' +
					compAttr + ' ' + ctrlAttr + ' ' + cssAttr + '>' +
					weights.map( function( w ){ return '<option value="' + w + '"' + ( w === value ? ' selected' : '' ) + '>' + w + '</option>'; } ).join('') +
					'</select></div>';
			}

			case 'text-align':
				return buttonGroup( [['left','\u2B05'],['center','\u2B0C'],['right','\u27A1'],['justify','\u2261']] );
			case 'text-transform':
				return buttonGroup( [['none','Aa'],['uppercase','AA'],['lowercase','aa'],['capitalize','Aa']] );
			case 'border-style':
				return buttonGroup( [['none','none'],['solid','\u25AC'],['dashed','\u2010\u2010'],['dotted','\u22EF']] );

			default:
				return '<div class="cff-design-control">' + labelHtml +
					'<input type="text" id="' + controlId + '" name="' + nameAttr + '" ' +
					compAttr + ' ' + ctrlAttr + ' ' + cssAttr + ' value="' + valueSafe + '"></div>';
		}
	};

	// Collapsed/expanded state for design groups.
	// Plain object, no string keys. Only expanded groups are stored.
	// Resets on page reload (in-memory only).
	$.fbuilder['_designGroupsState'] = {};

	$.fbuilder['setDesignGroupExpanded'] = function( origin, component, group, expanded ) {
		let s = $.fbuilder['_designGroupsState'];
		if ( expanded ) {
			( s[ origin ] ||= {} )[ component ] ||= {};
			s[ origin ][ component ][ group ] = true;
		} else if ( s[ origin ] && s[ origin ][ component ] ) {
			delete s[ origin ][ component ][ group ];
		}
	};

	$.fbuilder['cleanupDesignGroupsState'] = function( fieldName ) {
		delete $.fbuilder['_designGroupsState'][ fieldName ];
	};

	// ============================================================

	$.fbuilder['showAdvancedSettings'] = function( arg ) {
		function css_rules_datalist() {
            let css_rules = ['align-content', 'align-items', 'align-self', 'all', 'animation', 'animation-delay', 'animation-direction', 'animation-duration', 'animation-fill-mode', 'animation-iteration-count', 'animation-name', 'animation-play-state', 'animation-timing-function', 'backface-visibility', 'background', 'background-attachment', 'background-blend-mode', 'background-clip', 'background-color', 'background-image', 'background-origin', 'background-position', 'background-repeat', 'background-size', 'border', 'border-bottom', 'border-bottom-color', 'border-bottom-left-radius', 'border-bottom-right-radius', 'border-bottom-style', 'border-bottom-width', 'border-collapse', 'border-color', 'border-image', 'border-image-outset', 'border-image-repeat', 'border-image-slice', 'border-image-source', 'border-image-width', 'border-left', 'border-left-color', 'border-left-style', 'border-left-width', 'border-radius', 'border-right', 'border-right-color', 'border-right-style', 'border-right-width', 'border-spacing', 'border-style', 'border-top', 'border-top-color', 'border-top-left-radius', 'border-top-right-radius', 'border-top-style', 'border-top-width', 'border-width', 'bottom', 'box-shadow', 'box-sizing', 'caption-side', 'caret-color', 'clear', 'clip', 'clip-path', 'color', 'column-count', 'column-fill', 'column-gap', 'column-rule', 'column-rule-color', 'column-rule-style', 'column-rule-width', 'column-span', 'column-width', 'columns', 'content', 'counter-increment', 'counter-reset', 'cursor', 'direction', 'display', 'empty-cells', 'filter', 'flex', 'flex-basis', 'flex-direction', 'flex-flow', 'flex-grow', 'flex-shrink', 'flex-wrap', 'float', 'font', 'font-family', 'font-kerning', 'font-size', 'font-size-adjust', 'font-stretch', 'font-style', 'font-variant', 'font-weight', 'grid', 'grid-area', 'grid-auto-columns', 'grid-auto-flow', 'grid-auto-rows', 'grid-column', 'grid-column-end', 'grid-column-gap', 'grid-column-start', 'grid-gap', 'grid-row', 'grid-row-end', 'grid-row-gap', 'grid-row-start', 'grid-template', 'grid-template-areas', 'grid-template-columns', 'grid-template-rows', 'height', 'hyphens', 'justify-content', 'left', 'letter-spacing', 'line-height', 'list-style', 'list-style-image', 'list-style-position', 'list-style-type', 'margin', 'margin-bottom', 'margin-left', 'margin-right', 'margin-top', 'max-height', 'max-width', 'min-height', 'min-width', 'object-fit', 'object-position', 'opacity', 'order', 'outline', 'outline-color', 'outline-offset', 'outline-style', 'outline-width', 'overflow', 'overflow-x', 'overflow-y', 'padding', 'padding-bottom', 'padding-left', 'padding-right', 'padding-top', 'page-break-after', 'page-break-before', 'page-break-inside', 'perspective', 'perspective-origin', 'pointer-events', 'position', 'quotes', 'right', 'scroll-behavior', 'table-layout', 'text-align', 'text-align-last', 'text-decoration', 'text-decoration-color', 'text-decoration-line', 'text-decoration-style', 'text-indent', 'text-justify', 'text-overflow', 'text-shadow', 'text-transform', 'top', 'transform', 'transform-origin', 'transform-style', 'transition', 'transition-delay', 'transition-duration', 'transition-property', 'transition-timing-function', 'user-select', 'vertical-align', 'visibility', 'white-space', 'width', 'word-break', 'word-spacing', 'word-wrap', 'writing-mode', 'z-index'],
            output = '<datalist id="cff-css-rules-datalist">';

			for ( let i in css_rules )
				output += '<option value="'+cff_esc_attr( css_rules[i] )+'"></option>';
			output += '</datalist>';
			return output;
		};

		$.fbuilder['css_rule_pair'] = function( component, rule, value, restrict ) {
            let output = '';

			rule  = rule  || '';
			value = value || '';
			restrict = restrict || false;

            output += '<div class="css-rule" style="margin-top:3px;">'+
				'<div class="column width50"><input type="text" data-cff-css-component="'+cff_esc_attr(component)+'" name="advanced[css][css_rule][]" value="'+cff_esc_attr(rule)+'" class="large" placeholder="CSS rule" list="cff-css-rules-datalist" aria-label="CSS rule name" ' + ( restrict ? 'readonly' : '' )+ '></div>'+
				'<div class="column width50">'+
                '<input type="text" data-cff-css-component="' + cff_esc_attr(component) + '" name="advanced[css][css_value][]" value="' + cff_esc_attr(value) + '" placeholder="CSS value" style="width:' + (restrict ? '100%' : 'calc( 100% - 30px )') + ';" aria-label="CSS rule value" class="' + (fbuilderjQuery.fbuilder['isCSSColorRule'](rule) ? 'cff-coloris' : '' ) + '" autocomplete="off">'+
				(!restrict ? '<input type="button" data-cff-css-component="'+cff_esc_attr(component)+'" value="-" class="button-secondary cff-css-rule-delete">' : '')+
				'</div>'+
				'<div class="clearer"></div>'+
				'</div>';
            return output;
		};

		let output = '';
		if( 'advanced' in arg ) {
			if ( 'css' in arg.advanced ) {
				output += css_rules_datalist();

				if ( 'ftype' in arg ) {
					// Top Message fields
                    output += '<details style="margin-top:8px;padding-bottom:8px;margin-bottom:8px !important;font-size:12px;"><summary style="color:var(--wp-admin-theme-color);cursor:pointer;">Help: How to customize styles?</summary><p style="font-style:italic;font-size:12px;border-left:1px solid #ccc;padding-left:8px;">You can customize the appearance of a field\'s components by adding CSS rules. If you require more control over the field\'s styles, you can assign a class name to the field through the <a href="javascript:fbuilderjQuery(\'.cff-field-settings-tab-header-basic\').trigger(\'click\');fbuilderjQuery(\'#sCsslayout\').trigger(\'focus\');">"Add CSS Layout Keywords"</a> attribute in the "Basic Settings" tab and define it using the "Customize Form Design" attribute in the "Form Settings &gt; Advanced Settings" tab.</p></details>';

					if(
						'hidefield' in arg &&
						'ftype' in arg &&
						-1 == ['fCalculated'].indexOf( arg.ftype )
					) {
						output += '<div style="padding-bottom:20px;display:flex;align-items:start;"><input type="checkbox" id="sHideField" name="sHideField" ' + (arg.hidefield ? 'CHECKED' : '') + ' style="margin-top:0;"> <label for="sHideField" style="display:inline-block;margin-top:0;">Hide field. To display the field, you must use the SHOWFIELD("'+arg.name+'") operation, or SHOWFIELD('+arg.name+'|n) in the equations context.</label></div>';
					}
				} else {
					// Top Message form
				output += '<p style="font-style:italic;padding-bottom:20px;">CSS rules are made to the form preview and public website. To input CSS blocks directly, scroll to the <a href="javascript:void(0);" onclick="document.getElementsByClassName(\'cff-editor-container\')[0].scrollIntoView({behavior:\'smooth\', block: \'end\'});">"<span style="font-weight:bold;">Customize Form Design</span>" attribute</a> <span style="font-style:normal; font-weight:bold; font-size:1.3em;">&ShortDownArrow;</span></p>';
				}

				let components = arg.advanced.css,
					c,
					designState = fbuilderjQuery.fbuilder['_designGroupsState'],
					origin      = ( 'ftype' in arg ) ? arg.name : 'form';

				for ( let i in components ) {
					c = components[i];
					let used_rules = {};
					output += '<fieldset class="cff-design-component" data-cff-component-key="' + cff_esc_attr(i) + '">';
					output += '<legend>' + ( 'label' in c ? cff_sanitize(c['label'], true) : cff_esc_attr(i) ) + '</legend>';

					if ( 'restrict' in c ) {
						// Restricted component: render the predefined rule(s) as read-only text input pair(s)
						output += '<div id="cff-css-rules-container-' + cff_esc_attr(i) + '">';
						if ( 'rules' in c ) {
							for ( let j in c['rules'] ) {
								used_rules[ j ] = true;
								output += fbuilderjQuery.fbuilder['css_rule_pair']( i, j, c['rules'][j], true );
							}
						}
						output += '</div>';
					} else {
						// Render visual design controls grouped by category
						let compControls = fbuilderjQuery.fbuilder['getComponentControls']( i );
						if ( compControls && compControls.groups ) {
							for ( let g = 0; g < compControls.groups.length; g++ ) {
								let group = compControls.groups[g];

								// Determine if the group should be initially expanded.
								// Expanded if: (a) the user previously expanded it (in-memory state), OR
								// (b) any control in the group has a value already set.
								let hasValue = false;
								if ( 'rules' in c ) {
									let rules = c['rules'];
									for ( let k = 0; k < group.controls.length; k++ ) {
										let def = fbuilderjQuery.fbuilder['designControls'][ group.controls[k] ];
										if ( ! def || ! def.css ) continue;
										used_rules[ def.css ] = true;
										if ( def.css in rules && rules[ def.css ] !== '' ) {
											hasValue = true;
										}
									}
								}
								let remembered = !!( designState[ origin ] && designState[ origin ][ i ] && designState[ origin ][ i ][ group.name ] );
								let collapsed  = !( remembered || hasValue );

								output += '<fieldset class="cff-design-group' + ( collapsed ? ' cff-design-group--collapsed' : '' ) + '" ' +
									'data-cff-group="' + cff_esc_attr(group.name) + '" ' +
									'data-cff-origin="' + cff_esc_attr(origin) + '" ' +
									'data-cff-component="' + cff_esc_attr(i) + '">';
								output += '<legend class="cff-design-group__legend" role="button" tabindex="0" aria-expanded="' + ( collapsed ? 'false' : 'true' ) + '"><span class="cff-design-group__chevron" aria-hidden="true">\u25B6</span> ' + cff_esc_attr(group.name) + '</legend>';
								output += '<div class="cff-design-group__body">';
								for ( let k = 0; k < group.controls.length; k++ ) {
									let controlKey = group.controls[k],
										def = fbuilderjQuery.fbuilder['designControls'][ controlKey ];
									if ( def ) {
										let cssProp = def.css,
											value   = ( 'rules' in c && cssProp in c['rules'] ) ? c['rules'][ cssProp ] : '';
										used_rules[ cssProp ] = true;
										output += fbuilderjQuery.fbuilder['renderDesignControl']( i, controlKey, value );
									}
								}
								output += '</div></fieldset>';
							}
						}

						// Custom rules section for any rule whose CSS property is not covered by the curated controls
						let unmappedRules = {};
						if ( 'rules' in c ) {
							for ( let j in c['rules'] ) {
								if ( ! used_rules[ j ] ) {
									unmappedRules[ j ] = c['rules'][ j ];
								}
							}
						}

						output += '<div class="cff-design-custom-rules">';
						output += '<div class="cff-design-custom-rules__header">Custom rules (advanced)</div>';
						output += '<div class="cff-design-custom-rules__body" id="cff-css-rules-container-' + cff_esc_attr(i) + '">';
						for ( let j in unmappedRules ) {
							output += fbuilderjQuery.fbuilder['css_rule_pair']( i, j, unmappedRules[ j ], false );
						}
						// Always show one empty row so the user can add a new custom rule
						output += fbuilderjQuery.fbuilder['css_rule_pair']( i );
						output += '</div>';
						output += '<div style="text-align:right;margin-top:4px;"><input type="button" class="button-secondary" value="Add custom rule" onclick="fbuilderjQuery(\'#cff-css-rules-container-' + cff_esc_attr(i) + '\').append(fbuilderjQuery.fbuilder.css_rule_pair(\'' + cff_esc_attr(i) + '\'));"></div>';
						output += '</div>';
					}

					output += '</fieldset>';
				}
			}
		}
		return output;
	};

	$.fbuilder['updateAdvancedSettings'] = function( e, c ) {
		let css = e.advanced.css;
		let rules = {};

		// 1) Read visual design controls (color, length, font-family, font-weight, button groups, text inputs)
		$('[data-cff-component="' + c + '"][data-cff-control]').each( function() {
			let $this     = $(this),
				cssProp   = $this.attr('data-cff-css'),
				controlKey = $this.attr('data-cff-control'),
				def       = fbuilderjQuery.fbuilder['designControls'][ controlKey ];
			if ( ! def || ! cssProp ) return;

			let value = '';
			if ( def.type === 'length' ) {
				// Combine number + unit (unit is looked up by DOM, not iterated).
				let num  = String( $this.val() || '' ).trim(),
					unit = String( $this.closest('.cff-design-control').find('[data-cff-role="unit"]').val() || 'px' ).trim();
				if ( num !== '' ) value = num + unit;
			} else if ( $this.is('button') ) {
				// Button group: only the active button sets the value
				if ( $this.hasClass('button-primary') ) {
					value = String( $this.attr('data-cff-value') || '' ).trim();
				}
			} else {
				value = String( $this.val() || '' ).trim();
			}

			value = cff_esc_attr( value.replace(/[\{\}]/g, '') );
			if ( value !== '' ) rules[ cssProp ] = value;
		});

		// 2) Read custom rules (legacy text input pairs) - rules whose CSS property is not in the curated controls
		$('[data-cff-css-component="'+c+'"][name^="advanced[css][css_rule]"]').each( function(i, el) {
			let css_rule = cff_esc_attr( String(this.value).trim() );
			if ( css_rule === '' ) return;
			let $row = $( el ).closest( '.css-rule' );
			let v = String( $row.find('[name^="advanced[css][css_value]"]').val() || '' ).trim();
			v = cff_esc_attr( v.replace(/[\{\}]/g, '') );
			if ( v !== '' ) rules[ css_rule ] = v;
		});

		css[c]['rules'] = rules;
		e.advanced.css = css;
	};

    $.fbuilder['advancedSettingsColorEvents'] = function() {
        function initializeColoris() {
            if (typeof Coloris !== 'undefined') {
				try {
					Coloris({ el: '.cff-coloris', wrap: true, focusInput: false, closeButton: true, clearButton: true, onChange: function(color, input){} });
				} catch (err) {}
			}
        };

        function colorisAttachDetach(evt) {
            let e = $(evt.currentTarget);
            let css_val_input = e.closest('.css-rule').find('[name^="advanced[css][css_value]"]');
            if ($.fbuilder['isCSSColorRule'](e.val())) {
                css_val_input.attr('data-coloris', '').addClass('cff-coloris');
            } else if (css_val_input.hasClass('cff-coloris')) {
                css_val_input.removeAttr('data-coloris').removeClass('cff-coloris').siblings('button').remove().end().unwrap('.clr-field');
            }
            initializeColoris();
        };

        function cssValidation( evt ) {
            let css_rule_row = $(evt.currentTarget).closest('.css-rule');
            let css_val  = String(css_rule_row.find('[name^="advanced[css][css_value]"]').val()).trim().toLowerCase();
            let css_rule = String(css_rule_row.find('[name^="advanced[css][css_rule]"]').val()).trim().toLowerCase();

            // Remove !important and final semicolor (;)
            css_val = css_val.replace(/;+$/, "");
            css_val = css_val.replace(/\s*!important\s*$/i, "");

            if (css_rule !== '') {
                css_rule_row.removeClass('cff-css-rule-value-error cff-css-rule-error');
                if (css_val !== '') {
                    css_rule_row[CSS.supports(css_rule, css_val) ? 'removeClass' : 'addClass'] ('cff-css-rule-value-error');
                } else {
                    css_rule_row[CSS.supports(css_rule, 'inherit') ? 'removeClass' : 'addClass']('cff-css-rule-error');
                }
            }
        };

        $(document).off("change", '[name^="advanced[css][css_rule]"]', colorisAttachDetach);
        $(document).on("change", '[name^="advanced[css][css_rule]"]', colorisAttachDetach);

        $(document).off("change", '[name^="advanced[css][css_rule]"],[name^="advanced[css][css_value]"]', cssValidation);
        $(document).on("change", '[name^="advanced[css][css_rule]"],[name^="advanced[css][css_value]"]', cssValidation);

		// Design group collapse/expand toggle
		function designGroupToggle( e ) {
			if ( e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ' ) return;
			e.preventDefault();
			let $legend = $( this );
			let $group  = $legend.closest( '.cff-design-group' );
			if ( ! $group.length ) return;
			let origin    = $group.attr( 'data-cff-origin' ),
				component = $group.attr( 'data-cff-component' ),
				group     = $group.attr( 'data-cff-group' ),
				nowOpen   = $group.hasClass( 'cff-design-group--collapsed' );
			$group.toggleClass( 'cff-design-group--collapsed' );
			$legend.attr( 'aria-expanded', nowOpen ? 'true' : 'false' );
			fbuilderjQuery.fbuilder['setDesignGroupExpanded']( origin, component, group, nowOpen );
		}
		$(document).off( 'click keydown', '.cff-design-group__legend' );
		$(document).on( 'click keydown', '.cff-design-group__legend', designGroupToggle );

        initializeColoris();
    };

	$.fbuilder.controls[ 'ffields' ] = function(){};
	$.extend( $.fbuilder.controls[ 'ffields' ].prototype,
		{
			form_identifier:"",
			name:"",
			fieldlayout:"default",
			shortlabel:"",
			index:-1,
			ftype:"",
			userhelp:"",
			audiotutorial:"",
			userhelpTooltip:false,
			tooltipIcon:false,
			csslayout:"",
			hidefield:false,
			advanced:{
				css:{
					container:{
						label: 'Field container div tag',
						rules:{}
					},
					label:{
						label: 'Field label',
						rules:{}
					},
					input:{
						label: 'Input tag',
						rules:{}
					},
					help:{
						label: 'Instructions for users',
						rules:{}
					}
				}
			},
			controlLabel:function( l ){ return this.name + ' - ' + l; },
			iconsContainer: function( i, d ){
				i = i || '';
				d = d || true;
                return '<div class="cff-field-controls">' +
                    '<div title="Open design settings (Design tab)" class="open-design ui-icon ui-icon-pencil"></div>' +
                    i +
                    (d ? '<div title="Duplicate (Ctrl+D)" class="copy ui-icon ui-icon-copy "></div>' : '')+
                    '<div title="Remove (Ctrl+M)" class="remove ui-icon ui-icon-trash "></div></div>';
			},
			init:function(){},
			initAdv:function(){},
			editItemEvents:function( e )
			{
				if( typeof e != 'undefined' && typeof e.length != 'undefined' )
				{
					for( var i = 0, h = e.length; i<h; i++ )
					{
						/**
						* s -> selector
						* e -> event name
						* l -> element
						* f -> function to apply the value
                        * x -> escape
                        * silent -> if true, the change won't trigger the reload of the form preview (used for changes that doesn't affect the field appearance such as predefined value)
						*/
						$(e[i].s).on(e[i].e, {obj:this, i:e[i]}, function(e, extraParams){
							let v = $(this).val();
							if(typeof e.data.i['f'] != 'undefined') v = e.data.i.f($(this), extraParams);
							e.data.obj[e.data.i.l] = ('x' in e.data.i && e.data.i.x) ? cff_esc_attr(v) : v;
                            let args = {'field': e.data.obj};
                            if ( 'silent' in e.data.i && e.data.i.silent ) {
                                args.silent = true;
                            }
							$.fbuilder.reloadItems( args );
						});
					}
				}

				$("#sTitle").on("input", {obj: this}, function(e)
					{
						var str = $(this).val();
						e.data.obj.title = str.replace(/\n/g,"<br />");
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("[name='sFieldLayout']").on("click change", {obj: this}, function(e)
					{
						e.data.obj.fieldlayout = $("[name='sFieldLayout']:checked").val();
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("[name='sSize']").on("click change", {obj: this}, function(e)
					{
						e.data.obj.size = $("[name='sSize']:checked").val();
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("#sShortlabel").on("input", {obj: this}, function(e)
					{
                        // Santize shortlabel to allow using it effectively as an selector in DS fields.
                        let v = String($(this).val())
                            .replace(/[\u0000-\u001F"\\]/g, '')
                            .replace(/\,/g, ' ')
                            .replace(/\s+/g, ' ')
                            .trim();
						e.data.obj.shortlabel = v;
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("#sReadonly").on("click", {obj: this}, function(e)
					{
						e.data.obj.readonly = $(this).is(':checked');
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("#sNumberpad").on("click", {obj: this}, function(e)
					{
						e.data.obj.numberpad = $(this).is(':checked');
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("#sAutocomplete").on("change", {obj: this}, function(e)
					{
						e.data.obj.autocomplete = $(this).val();
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("#sPredefined").on("input", {obj: this}, function(e)
					{
						e.data.obj.predefined = $(this).val();
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("#sPredefinedClick").on("click", {obj: this}, function(e)
					{
						e.data.obj.predefinedClick = $(this).is(':checked');
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("#sRequired").on("click", {obj: this}, function(e)
					{
						e.data.obj.required = $(this).is(':checked');
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("#sHideField").on("click", {obj: this}, function(e)
					{
						e.data.obj.hidefield = $(this).is(':checked');
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("#sExclude").on("click", {obj: this}, function(e)
					{
						e.data.obj.exclude = $(this).is(':checked');
						$.fbuilder.reloadItems( {'field': e.data.obj, refreshRequestCost: true} );
					});

				$("#sAccept_HTML").on("click", {obj: this}, function(e)
					{
						e.data.obj.accept_html = $(this).is(':checked');
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("#sUserhelp").on("input", {obj: this}, function(e)
					{
						e.data.obj.userhelp = $(this).val();
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("#sUserhelpTooltip").on("click", {obj: this}, function(e)
					{
						e.data.obj.userhelpTooltip = $(this).is(':checked');
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("#sAiAssistant").on("click", {obj: this}, function(e)
					{
						e.data.obj.aiAssistant = $(this).is(':checked');
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("#sTooltipIcon").on("click", {obj: this}, function(e)
					{
						e.data.obj.tooltipIcon = $(this).is(':checked');
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("#sAudioSrc").on("keyup change", {obj: this}, function(e)
					{
						e.data.obj.audiotutorial = $(this).val();
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				$("#sSelectAudioBtn").off('click').on("click", {obj: this}, function(e)
					{
						$.fbuilder[ 'loadMedia' ]('#sAudioSrc', 'audio');
						return false;
					});

				$("#sCsslayout").on("keyup", {obj: this}, function(e)
					{
						e.data.obj.csslayout = $(this).val().replace(/\,/g, ' ').replace(/\s+/g, ' ');
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

                $(".helpfbuilder").off('click');
				$(".helpfbuilder").on('click', function(evt)
					{
						let t = $(this).attr("text");
						if (t || $(this).hasClass('video')) {
							evt.preventDefault();
							evt.stopPropagation();
							if(t) alert($(this).attr("text"));
							else {
								let video_container = $("#cff-video-tutorial-modal");
								if ( video_container.length ) {
									video_container.find('iframe').attr('src', $(this).attr('href'));
									video_container.css({'opacity':0,'display':'block'}).animate({'opacity':1}, 'fast');
								} else {
									const popupWidth = Math.min(window.screen.width, 800);
									const popupHeight = Math.min(window.screen.height, 600);
									window.open( $(this).attr('href'), 'helpPopup', `width=${popupWidth},height=${popupHeight},scrollbars=yes,resizable=yes`);
								}
							}
							return false;
						}
					});
				$("#sDeveloperNotes").on("input", {obj: this}, function(e)
					{
						e.data.obj._developerNotes = $(this).val();
						$.fbuilder.reloadItems( {'field': e.data.obj} );
					});

				// Advanced section
				$(document).off("keyup change", '[name^="advanced[css]"]');
				$(document).on("keyup change", '[name^="advanced[css]"]', {obj: this}, function(e) {
					$.fbuilder['updateAdvancedSettings'](e.data.obj, $(this).attr('data-cff-css-component'));
					$.fbuilder.reloadItems({'field':e.data.obj});
				});
				$(document).off('click', '.cff-css-rule-delete');
				$(document).on('click', '.cff-css-rule-delete', {obj: this}, function(e) {
					$(this).closest('.css-rule').remove();
					$.fbuilder['updateAdvancedSettings'](e.data.obj, $(this).attr('data-cff-css-component'));
					$.fbuilder.reloadItems({'field':e.data.obj});
				});
				// Visual design controls (field-level)
				$(document).off("input change", '[data-cff-component]');
				$(document).on("input change", '[data-cff-component]', {obj: this}, function(e) {
					$.fbuilder['updateAdvancedSettings'](e.data.obj, $(this).attr('data-cff-component'));
					$.fbuilder.reloadItems({'field':e.data.obj});
				});
				$(document).off('click', '.cff-design-button-group__btn');
				$(document).on('click', '.cff-design-button-group__btn', {obj: this}, function(e) {
					e.preventDefault();
					let $btn = $(this);
					$btn.siblings('.cff-design-button-group__btn').removeClass('button-primary');
					$btn.addClass('button-primary');
					$.fbuilder['updateAdvancedSettings'](e.data.obj, $btn.attr('data-cff-component'));
					$.fbuilder.reloadItems({'field':e.data.obj});
				});
			},

			showColumnIcon:function()
			{
				let output = '';
				if ( 'csslayout' in this ) {
					if ( /\b((col\-(lg|md|sm|xs)\-\d+)|(column\d+))\b/i.test( this.csslayout) ) {
						return '<div class="sticker" title="Has column classes applied"><i class="sticker-x"></i></div>';
					}
				}
				return output;
			},

			showSpecialData:function()
			{
				if(typeof this.showSpecialDataInstance != 'undefined')
				{
					return this.showSpecialDataInstance();
				}
				else
				{
					return "";
				}
			},

			showEqualTo:function()
			{
				if(typeof this.equalTo != 'undefined')
				{
					return $.fbuilder.showSettings.showEqualTo(this.equalTo,this.name);
				}
				else
				{
					return "";
				}
			},

			showPredefined:function()
			{
				if(typeof this.predefined != 'undefined')
				{
					return $.fbuilder.showSettings.showPredefined(this.predefined,this.predefinedClick);
				}
				else
				{
					return "";
				}
			},
			/** Modified for showing required and readonly attributes **/
			showRequired:function()
			{
				var result = '';
                if(typeof this.autocomplete != 'undefined') result += $.fbuilder.showSettings.showAutocomplete(this.autocomplete);
				if(typeof this.required != 'undefined') result += $.fbuilder.showSettings.showRequired(this.required);
				if(typeof this.accept_html != 'undefined') result += $.fbuilder.showSettings.showAcceptHTML(this.accept_html);
				if(typeof this.exclude != 'undefined')  result += $.fbuilder.showSettings.showExclude(this.exclude);
				if(typeof this.select2 != 'undefined')  result += $.fbuilder.showSettings.showSelect2(this.select2);
				if(typeof this.readonly != 'undefined') result += $.fbuilder.showSettings.showReadonly(this.readonly);
				if(typeof this.nextPage != 'undefined') result += $.fbuilder.showSettings.showNextPage(this.nextPage, (typeof this.multiple == 'undefined') ? true : !this.multiple );
				if(typeof this.numberpad != 'undefined') result += $.fbuilder.showSettings.showNumberpad(this.numberpad);
				return result;
			},

			showSize:function()
			{
				if(typeof this.size != 'undefined')
				{
					return $.fbuilder.showSettings.showSize(this.size);
				}
				else
				{
					return "";
				}
			},

			showLayout:function()
			{
				if(typeof this.layout != 'undefined')
				{
					return $.fbuilder.showSettings.showLayout(this.layout);
				}
				else
				{
					return "";
				}
			},

			showRange:function()
			{
				if(typeof this.min != 'undefined')
				{
					return this.showRangeIntance();
				}
				else
				{
					return "";
				}
			},

			showFormat:function()
			{
				if(typeof this.dformat != 'undefined')
				{
					try
					{
						return this.showFormatIntance();
					} catch(e) {return "";}
				}
				else
				{
					return "";
				}
			},

			showChoice:function()
			{
				if(typeof this.choices != 'undefined')
				{
					return this.showChoiceIntance();
				}
				else
				{
					return "";
				}
			},

			showUserhelp:function()
			{
				return '<hr />' +
					$.fbuilder.showSettings.showUserhelp(this.userhelp,this.userhelpTooltip,this.tooltipIcon) +
					$.fbuilder.showSettings.showAudioTutorial(this.audiotutorial) +
					$.fbuilder.showSettings.showAIAssistant(this.aiAssistant) +
					'<hr />';
			},

			showCsslayout:function()
			{
				return $.fbuilder.showSettings.showCsslayout(this.csslayout);
			},

			showDeveloperNotes:function()
			{
				if(typeof this._developerNotes != 'undefined')
				{
					return '<hr><label for="sDeveloperNotes">Developer Notes</label><textarea class="large" name="sDeveloperNotes" id="sDeveloperNotes">'+cff_esc_attr(this._developerNotes)+'</textarea><div class="clearer"><span class="uh">Developer notes. Only visible in the Form Builder</span></div><hr>';
				}
				else
				{
					return "";
				}
			},

			showAdvancedSettings:function()
			{
				return $.fbuilder['showAdvancedSettings'](this);
			},

			fieldSettingsTabs:function( basic )
			{
				this.initAdv();
				let output = basic,
					has_advanced = ( 'advanced' in this ) ? true : false;

				if ( has_advanced ) {
					output = '<div class="cff-field-settings-tabs-headers">'+
						'<div class="cff-field-settings-tab-header-basic cff-field-settings-tab-active">Basic Settings</div>'+
						'<div class="cff-field-settings-tab-header-advanced">Design Settings</div>'+
					'</div>'+
					'<div class="cff-field-settings-tabs-bodies">'+
						'<div class="cff-field-settings-tab-body-basic cff-field-settings-tab-body-active">' + output + '<!-- Embed Basic Extra --></div>'+
						'<div class="cff-field-settings-tab-body-advanced">' + this.showAdvancedSettings() + '</div>'+
					'</div>';
				} else {
					output += '<!-- Embed Basic Extra -->';
				}

				return output;
			},
			showAllSettings:function()
			{
				return this.fieldSettingsTabs(this.showFieldType()+this.showTitle()+this.showShortLabel()+this.showName()+this.showSize()+this.showLayout()+this.showFormat()+this.showRange()+this.showRequired()+this.showSpecialData()+this.showEqualTo()+this.showPredefined()+this.showChoice()+this.showUserhelp()+this.showCsslayout());
			},

			showFieldType:function()
			{
				return $.fbuilder.showSettings.showFieldType(this.ftype);
			},

			showTitle:function()
			{
				return $.fbuilder.showSettings.showTitle(this.title, 'fieldlayout' in this ? this.fieldlayout : null );
			},

			showName:function()
			{
				return $.fbuilder.showSettings.showName(this.name)+this.showDeveloperNotes();
			},

			showShortLabel:function()
			{
				return $.fbuilder.showSettings.showShortLabel(this.shortlabel);
			},

			display:function()
			{
				return 'Not available yet';
			},

			show:function()
			{
				return 'Not available yet';
			}
		}
	);

	document.getElementById('cpformconf')?.addEventListener('formdata', function(event) {
		const data = event.formData;
		if (!data.has('form_structure')) return;

		const editorNames = new Set();
		const settingsNames = new Set();
		for (const control of this.elements) {
			if (!control.name) continue;
			if (control.closest('#tabs-2, #tabs-3')) editorNames.add(control.name);
			else settingsNames.add(control.name);
		}

		// Field and form editor values already travel in form_structure.
		for (const name of editorNames) {
			if (!settingsNames.has(name)) data.delete(name);
		}
	});

	function shrinkBuilder() {
		$('#metabox_form_structure').removeClass('fullscreen');
		if ('lockToBuilder' in $.fbuilder) $.fbuilder.lockToBuilder();
	}

	(function(){
		const form = document.getElementById('cpformconf');
		if (!form) return;

		const payment = document.getElementById('metabox_payment_settings');
		const gateways = document.getElementById('cff-payment-gateways-accordion');
		const checksum = document.getElementById('request_cost_sum');
		const equation = document.getElementById('request_cost_equation');
		const equationHint = document.getElementById('request_cost_equation_empty_notice');
		const errors = new Map([
			[checksum, document.getElementById('request_cost_sum_error')],
			[equation, document.getElementById('request_cost_equation_invalid_warning')]
		]);
		const messages = {
			'required': 'requiredMessage',
			'invalid-equation': 'invalidMessage',
			'validation-unavailable': 'requestError'
		};
		let checkingEquation = false;
		let validatedPayload;
		let startingPreview = false;

		function setError(field, message, preview = false) {
			const notice = errors.get(field);
			notice.querySelector('strong').textContent = message ? payment.dataset[preview ? 'previewErrorTitle' : 'saveErrorTitle'] : '';
			notice.querySelector('span').textContent = message && preview ? payment.dataset.previewErrorContext + ' ' + message : message;
			notice.style.display = message ? 'block' : 'none';
			field.classList.toggle('cff-settings-hint-red', !!message);
			if (message) {
				field.setAttribute('aria-invalid', 'true');
				field.setAttribute('aria-describedby', notice.id);
			} else {
				field.removeAttribute('aria-invalid');
				field.removeAttribute('aria-describedby');
			}
		}

		function showError(field, reason, preview = false, source = null, message = '') {
			const notice = errors.get(field);
			setError(field, message || notice.dataset[messages[reason]], preview);
			form.dispatchEvent(new CustomEvent('cff-payment-settings-invalid', {
				bubbles: true,
				detail: {action: preview ? 'preview' : 'save', field, reason, source}
			}));
			const workspace = form.closest('.cff-form-builder-backend');
			if (!workspace.cffOpenSettingsTarget || !workspace.cffOpenSettingsTarget('#' + notice.id, false)) {
				if ($('#metabox_form_structure').hasClass('fullscreen')) shrinkBuilder();
				payment.classList.remove('cff-metabox-closed');
				payment.classList.add('cff-metabox-opened');
				notice.scrollIntoView({block: 'center'});
			}
			const select2 = field === checksum && field.nextElementSibling;
			const focusTarget = select2 && select2.matches('.select2') && select2.querySelector('.select2-search__field');
			requestAnimationFrame(function(){
				(focusTarget || field).focus({preventScroll: true});
			});
		}

		function updateRequirements() {
			const enabled = gateways.querySelector('.cff-metabox.cff-payment-gateway-enabled');
			const mode = form.elements.check_request_cost.value;
			checksum.required = !!enabled && mode === '1';
			equation.required = !!enabled && mode === '2';
			errors.forEach(function(notice, field){
				if (!field.required && notice.querySelector('strong').textContent) setError(field, '');
			});
		}

		function equationPayload() {
			return $.param({
				action: 'cff_validate_request_cost_equation',
				_cpcff_nonce: form.elements._cpcff_nonce.value,
				cp_calculatedfieldsf_id: form.elements.cp_calculatedfieldsf_id.value,
				form_structure: form.elements.form_structure.value,
				request_cost: form.elements.request_cost.value,
				request_cost_equation: equation.value
			});
		}

		function paymentSettingsComplete(preview, source) {
			updateRequirements();
			if (checksum.required && !checksum.selectedOptions.length) {
				showError(checksum, 'required', preview, source);
				return false;
			}
			if (equation.required && !equation.value.trim()) {
				showError(equation, 'required', preview, source);
				return false;
			}
			return true;
		}

		function closePreview(popup) {
			popup.close();
			delete window.cff_form_preview_window;
		}

		function submitPreview(popup, source) {
			if (popup.closed) return;

			const target = form.getAttribute('target');
			const marker = $('<input type="hidden" name="preview" value="1">').appendTo(form);
			const event = $.Event('submit');
			form.setAttribute('target', 'cff_form_preview_window');
			try {
				$(form).trigger(event, [popup, source]);
			} finally {
				marker.remove();
				if (target === null) form.removeAttribute('target');
				else form.setAttribute('target', target);
			}
			if (!event.isDefaultPrevented()) {
				$.fbuilder.formWasModified = false;
				popup.focus();
			} else if (!checkingEquation) {
				closePreview(popup);
			}
		}

		$.fbuilder.preview = function(source){
			if (startingPreview || checkingEquation || !paymentSettingsComplete(true, source)) return;

			if (window.cff_form_preview_window) closePreview(window.cff_form_preview_window);
			const width = screen.width * 0.8;
			const height = screen.height * 0.7;
			const left = (screen.width - width) / 2;
			const top = (screen.height - height) / 2;
			const popup = window.open('', 'cff_form_preview_window', 'resizeable,scrollbars,width=' + width + ',height=' + height + ',left=' + left + ',top=' + top);
			if (!popup) return;

			window.cff_form_preview_window = popup;
			startingPreview = true;
			setTimeout(function(){
				startingPreview = false;
				submitPreview(popup, source);
			}, 500);
		};

		updateRequirements();
		new MutationObserver(updateRequirements).observe(gateways, {subtree: true, attributes: true, attributeFilter: ['class']});
		$(form).on('change', '[name="check_request_cost"]', updateRequirements);
		$(form).on('input change', '#request_cost_sum, #request_cost_equation', function(){
			setError(this, '');
			if (this === equation) equationHint.hidden = !!equation.value.trim();
		});
		form.addEventListener('invalid', function(event){
			if (!errors.has(event.target)) return;
			event.preventDefault();
			showError(event.target, 'required');
		}, true);

		$(form).on('submit', function(event, previewWindow, previewSource){
			const preview = !!previewWindow;
			const submitter = event.originalEvent && event.originalEvent.submitter;
			const source = preview ? previewSource : submitter;
			if (startingPreview || checkingEquation || !paymentSettingsComplete(preview, source)) return false;
			if (equation.required) {
				const payload = equationPayload();
				if (validatedPayload !== payload) {
					checkingEquation = true;
					function afterValidation(response) {
						checkingEquation = false;
						if (previewWindow && previewWindow.closed) return;
						updateRequirements();
						if (equation.required && payload === equationPayload()) {
							if (!response || response.success !== true || response.data !== true) {
								if (previewWindow) closePreview(previewWindow);
								const checked = response && response.success === true;
								const message = checked && response.data && typeof response.data.message === 'string' ? response.data.message : '';
								showError(equation, checked ? 'invalid-equation' : 'validation-unavailable', preview, source, message);
								return;
							}
							validatedPayload = payload;
						}
						if (previewWindow) submitPreview(previewWindow, source);
						else form.requestSubmit(submitter || undefined);
						validatedPayload = undefined;
					}
					$.ajax({url: ajaxurl, type: 'POST', data: payload, dataType: 'json', timeout: 15000})
						.done(afterValidation).fail(function(){ afterValidation(null); });
					return false;
				}
			}
			if (!previewWindow) $.fbuilder.delete_form_preview_window();
		});
	})();

	$( '.cff-metabox .hndle' ).on( 'click', function(){
		var e = $( this ).closest('.cff-metabox');
		e.toggleClass( 'cff-metabox-opened cff-metabox-closed' );
		$.post(
			'admin.php?page=cp_calculated_fields_form',
			{
				'cff-metabox-id' : e.attr('id'),
				'cff-metabox-action' : e.hasClass( 'cff-metabox-opened' ) ? 'open' : 'close',
				'cff-metabox-nonce'  : cff_metabox_nonce || 0
			}
		);
	} );

	$( '.cff-attach-file' ).on( 'click', function(evt) {
		var field = $(this).closest('tr').find('[type="text"]'),
			media = wp.media(
						{
							title: 'Select file',
							multiple: false
						}
					).on(
						'select',
						(function( field ){
							return function() {
								var attachment = media.state().get('selection').first().toJSON(),
									url = attachment.url;
								field.val( url );
							};
						})( field )
					).open();
	} );

    $(document).on('click', '.cff-admin-message', function(evt) {
        evt.preventDefault();
        evt.stopPropagation();
        $(this).fadeOut(400, function() {
			$(this).remove();
		});
    });

    function dismissAdminMessages() {
        setTimeout(function() {
            $('.cff-admin-message').trigger('click');
        }, 3000);
    }
    // Modern starts the countdown after the builder has loaded its form data.
    if (document.querySelector('[data-cff-workspace]') && document.documentElement.classList.contains('cff-builder-loading')) {
        $(document).one('cff-builder-ready', dismissAdminMessages);
    } else {
        dismissAdminMessages();
    }

	// Redirect to the admin list sections
	function cff_jump_to_section() {
		const scrollToSection = function( sectionId ) {
			const section = document.getElementById( sectionId );
			if ( !section ) return;

			const bookmark = document.getElementById( window.location.hash.slice(1) );
			( bookmark && section.contains(bookmark) ? bookmark : section ).scrollIntoView();
		};

		if ( /cp_calculated_fields_form_sub_troubleshoots_settings/i.test(document.location.search) ) {
			scrollToSection('metabox_troubleshoot_area');
		}
		if ( window.location.hash === '#request_cost' && !document.querySelector('.cff-form-builder-backend[data-cff-workspace]') ) {
			const payment = document.getElementById('metabox_payment_settings');
			if ( payment ) {
				payment.classList.remove('cff-metabox-closed');
				payment.classList.add('cff-metabox-opened');
				scrollToSection(payment.id);
			}
		}
		$( '#cff-ai-assistant-container' ).draggable({ handle: ".cff-ai-assistan-title", containment: "window",  drag: function(evt, ui) {
			ui.position.top = Math.max(35, ui.position.top);
		}});
	};

	if (document.readyState === 'complete') {
		cff_jump_to_section();
	} else {
		window.addEventListener('load', function(){cff_jump_to_section();});
	}

	$(document).on('keypress', '.cff_form_builder input[type="text"],.cff_form_builder input[type="number"]', function( evt ) {
		var keycode = (evt.keyCode ? evt.keyCode : evt.which);
		if( keycode == 13 ) {
			evt.preventDefault();
			evt.stopPropagation();
			return false;
		}
	});

	window['cff_getScrollForURL'] = function( symbol ) {
		symbol = symbol || '&';
		let output = '';
		if('scrollY' in window) output = symbol + 'scrolly='+window.scrollY+'&scrollx='+window.scrollX;
		return output;
	};

	// Scroll page if scrollx and scrolly parameters are availables in the URL
	(function(){
		// Modern panels are mounted after this legacy page-scroll restoration.
		if (document.querySelector('[data-cff-workspace]')) return;
		try {
			const mssg = $('.form-builder-error-messages');
			if ( mssg.length && ! mssg.filter(':empty').length ) return;
			const urlParams = new URLSearchParams(window.location.search);
            if ( urlParams.has('le') ) return; // Do not apply when editing an entry.
			const hash = window.location.hash;
			if ( hash !== '' ) {
				const el = document.querySelector(hash);
				if (el) el.scrollIntoView({ behavior: 'auto', block: 'start' });
				return;
			}
			const scroll_x = urlParams.get('scrollx');
			const scroll_y = urlParams.get('scrolly');
			if ( scroll_x !== null && scroll_y !== null && 'scrollTo' in window ) {
				window.scrollTo(scroll_x, scroll_y);
			}
		} catch(err){}
	})();
