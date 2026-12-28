<?php
/** Parent Portal 5.2.0 (#18): Who Am I by character name and family, never the code or DISC. */

t( 'character line from the profile', function () {
    eq( MFSD_Parent_Portal_Data::character_line( array( 'code' => 'ISFJ', 'name' => 'The Defender', 'family' => 'Sentinel' ) ), 'The Defender (Sentinel family)' );
} );

t( 'no profile: no line', function () {
    eq( MFSD_Parent_Portal_Data::character_line( null ), '' );
    eq( MFSD_Parent_Portal_Data::character_line( array( 'code' => 'ISFJ' ) ), '' );
} );
