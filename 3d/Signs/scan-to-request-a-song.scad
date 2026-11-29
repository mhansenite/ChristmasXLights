// Millimeters. Print flat, text upward. Base ends at Z=2 mm.
// Change filament at Z=2 mm for contrasting raised text.
$fn = 64;
width = 240;
height = 100;
base_thickness = 2;
letter_height = 1.2;
corner_radius = 6;
mount_hole_diameter = 5;
font = "Arial:style=Bold";

module plate() {
    linear_extrude(base_thickness)
        difference() {
            offset(r=corner_radius)
                square([width-2*corner_radius, height-2*corner_radius], center=true);
            for (x = [-width/2+9, width/2-9])
                for (y = [-height/2+9, height/2-9])
                    translate([x,y]) circle(d=mount_hole_diameter);
        }
}

module lettering(label, y, size) {
    translate([0,y,base_thickness-0.02])
        linear_extrude(letter_height+0.02)
            text(label, size=size, font=font, halign="center", valign="center");
}

union() {
    plate();
    lettering("SCAN TO REQUEST", 20, 17);
    lettering("A SONG", -19, 30);
}
