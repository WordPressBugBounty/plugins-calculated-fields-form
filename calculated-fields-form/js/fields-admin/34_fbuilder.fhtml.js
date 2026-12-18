	$.fbuilder.typeList.push(
		{
			id:"fhtml",
			name:"HTML Content",
			control_category:1
		}
	);
	$.fbuilder.controls['fhtml']=function(){  this.init();  };
	$.extend(
		true,
		$.fbuilder.controls['fhtml'].prototype,
		$.fbuilder.controls['ffields'].prototype,
		{
			ftype:"fhtml",
			_developerNotes:'',
			allowscript:-1,
			replaceShortcodes:0,
			fcontent: "",
			initAdv:function(){
					delete this.advanced.css['label'];
					delete this.advanced.css['input'];
					delete this.advanced.css['help'];
				},
			display:function( css_class )
				{
					css_class = css_class || '';
					let content = cff_sanitize( this.fcontent, ( this.allowscript == -1 || this.allowscript ) ? false : true );

					content = /^\s*$/.test(content) ? '&lt;HTML&gt;' : content.replace( /<\s*(input|textarea|button|select|radio|checkbox)(\b)/ig, '<$1 disabled $2' );

					return '<div data-control="'+this.ftype+'" class="fields '+this.name+' '+this.ftype+' '+css_class+' fhtml" id="field'+this.form_identifier+'-'+this.index+'" title="'+this.controlLabel('HTML Content')+'"><div class="arrow ui-icon ui-icon-grip-dotted-vertical "></div>'+this.iconsContainer('', false)+'<span class="developer-note">'+cff_esc_attr(this._developerNotes)+'</span>'+this.showColumnIcon()+'<div class="fhtml-content">'+content+'</div><div class="clearer"></div></div>';
				},
			editItemEvents:function()
				{
					let addRemoveMessage = function(){
						let l = $('[for="sAllowscript"]');
						l.find('.cff-warning').remove();
						if (
							! $('[name="sAllowscript"]:checked').length &&
							/(\b(on[a-z]+)\s*=)|(<\s*(?:script|style|link|textarea|select|input|button|checkbox|radio)\b)/i.test($('#sContent').val())
						) {
							l.append('<div class="cff-warning">Your content includes advanced code. Please enable the "Accept advanced code in content" option to prevent its removal.</div>');
						}
					};
					addRemoveMessage();
					var evt=[
						{s:'[name="sAllowscript"]', e:"change", l:"allowscript", f: function(el){
							addRemoveMessage();
							return (el.is(':checked')) ? 1 : 0;}
						},
						{s:'[name="sReplaceShortcodes"]', e:"change", l:"replaceShortcodes", f: function(el){
							return (el.is(':checked')) ? 1 : 0;}
						},
						{s:"#sContent",e:"change keyup", l:"fcontent", f: function(el){
							addRemoveMessage();
							return el.val();
						}}
					];
					$.fbuilder.controls['ffields'].prototype.editItemEvents.call(this,evt);

					// Code Editor
					if('codeEditor' in wp)
					{
						setTimeout(function(){
                            if($('#tabs-2 .CodeMirror').length) return;
							try{ delete HTMLHint.rules['spec-char-escape']; } catch(err) {}
							var htmlEditorSettings = wp.codeEditor.defaultSettings ? _.clone(wp.codeEditor.defaultSettings) : {}, editor;
							htmlEditorSettings.codemirror = _.extend(
								{},
								htmlEditorSettings.codemirror,
								{
									indentUnit: 2,
									tabSize: 2,
									autoCloseTags: false,
									mode:{name:'htmlmixed'}
								}
							);
							htmlEditorSettings['htmlhint']['spec-char-escape'] = false;
							htmlEditorSettings['htmlhint']['alt-require'] = false;
							htmlEditorSettings['htmlhint']['tag-pair'] = false;
							if($('#sContent').length) {
								editor = wp.codeEditor.initialize($('#sContent'), htmlEditorSettings);
								editor.codemirror.on('change', function(cm){ $('#sContent').val(cm.getValue()).trigger('change');});
								editor.codemirror.on('keydown', function(cm, evt){
									if ( 'Escape' == evt.key && $('.CodeMirror-hint').length ) {
										evt.stopPropagation();
									}
								});
							}

							const container = $('#sContent').closest('.cff-editor-container');
							function setFullscreen(fullscreen) {
								container.toggleClass('fullscreen', fullscreen);
								container.closest('#tabs-2').css('overflow-y', fullscreen ? 'hidden' : 'auto');
								container.closest('.ctrlsColumn').css('z-index', fullscreen ? 99991 : 999);
								if (!fullscreen && 'lockToBuilder' in $.fbuilder) $.fbuilder.lockToBuilder();
								try { editor.codemirror.refresh(); } catch(err) {console.log(err);}
							}
							container.find('.cff-editor-extend-shrink, #cff-fullscreen-shrink').on('click', function(){
								setFullscreen(!container.hasClass('fullscreen'));
							});
							container.closest('form')
								.off('cff-payment-settings-invalid.cffHtmlEditor')
								.on('cff-payment-settings-invalid.cffHtmlEditor', function(){
									if (container[0].isConnected && container.hasClass('fullscreen')) setFullscreen(false);
								});

						}, 10);
					}
				},
			showContent:function()
				{
					if( this.allowscript == -1 ) {
						this.allowscript = 0;
						if( /(<script\b)|(\bon[a-z]+\s*=)|(<style\b)|(<link\b)|(<textarea\b)|(<select\b)|(<input\b)|(<button\b)|(<checkbox\b)|(<radio\b)/i.test( this.fcontent ) ) {
							this.allowscript = 1;
						}
						$('[name="sAllowscript"]').trigger('change');
					}
                    return '<div><label for="sReplaceShortcodes"><input type="checkbox" name="sReplaceShortcodes" id="sReplaceShortcodes" ' + (this.replaceShortcodes ? 'CHECKED' : '') + '> Replace shortcodes in the HTML content<br><i>(Sanitizing and preprocessing replacement content affects some shortcodes)</i></label></div><div><label for="sAllowscript"><input type="checkbox" name="sAllowscript" id="sAllowscript" ' + (this.allowscript ? 'CHECKED' : '') +'> Accept advanced code in content as JavaScript code</label><hr /></div><div class="cff-editor-container"><div style="display:flex;flex-direction:row;align-items:end;gap:5px;padding-right:5px;"><label style="display:block;flex-grow:1;" for="sContent"><div class="cff-editor-extend-shrink" title="Fullscreen"></div>HTML Content</label><input type="button" class="button cff-ai-assistant" value="AI" onclick="if(\'cff_ai_assistant_open\' in window) cff_ai_assistant_open(\'html\');"><input type="button" id="cff-css-preview" class="button button-primary" value="Preview" onclick="fbuilderjQuery.fbuilder.preview( this );" title="Preview"><input type="button" id="cff-fullscreen-shrink" class="button button-secondary" value="&#10006;" title="Shrink"></div><textarea class="large" name="sContent" id="sContent" style="height:150px;">'+cff_esc_attr(this.fcontent)+'</textarea></div>';
				},
			showAllSettings:function()
				{
					return this.fieldSettingsTabs(this.showFieldType()+this.showName()+this.showContent()+this.showCsslayout());
				}
		}
	);