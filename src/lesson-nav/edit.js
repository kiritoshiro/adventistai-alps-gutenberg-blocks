import { __ } from '@wordpress/i18n';
import { PanelBody, SelectControl, TextControl } from '@wordpress/components';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';

const domain = 'alps-gutenberg-blocks';
const fieldProps = { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };

export default function LessonNavEdit( { attributes, setAttributes, context } ) {
  const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );
  return (
    <div { ...useBlockProps() }>
      <InspectorControls>
        <PanelBody title={ __( 'Navigacija', domain ) }>
          <SelectControl { ...fieldProps } label={ __( 'Išdėstymas', domain ) } value={ attributes.layout }
            options={ [
              { label: __( 'Pamokų numeriai (šone)', domain ), value: 'grid' },
              { label: __( 'Pamokų sąrašas (šone)', domain ), value: 'list' },
              { label: __( 'Juosta virš teksto', domain ), value: 'bar' },
              { label: __( 'Ankstesnė ir kita (teksto pabaigoje)', domain ), value: 'pager' },
            ] }
            onChange={ set( 'layout' ) } />
          <TextControl { ...fieldProps } label={ __( 'Ketvirčio puslapis', domain ) }
            help={ __( 'Puslapio ID, pvz. 5648. Tuščia – ketvirčio pavadinimas be nuorodos.', domain ) }
            value={ attributes.page } onChange={ set( 'page' ) } />
          <TextControl { ...fieldProps } label={ __( 'Ketvirčio kategorija', domain ) }
            help={ __( 'Nebūtina. Tuščia – šio įrašo kategorija.', domain ) }
            value={ attributes.category } onChange={ set( 'category' ) } />
        </PanelBody>
      </InspectorControls>
      <ServerSideRender block={ metadata.name } attributes={ attributes } urlQueryArgs={ { post_id: context.postId } } />
    </div>
  );
}
