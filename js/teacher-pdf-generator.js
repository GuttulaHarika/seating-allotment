// Function to generate PDF of teacher room allocations
async function generateTeacherAllocationPdf() {
    try {
        // Create a loading indicator
        const loadingDiv = document.createElement('div');
        loadingDiv.style.position = 'fixed';
        loadingDiv.style.top = '0';
        loadingDiv.style.left = '0';
        loadingDiv.style.width = '100%';
        loadingDiv.style.height = '100%';
        loadingDiv.style.backgroundColor = 'rgba(0,0,0,0.5)';
        loadingDiv.style.display = 'flex';
        loadingDiv.style.justifyContent = 'center';
        loadingDiv.style.alignItems = 'center';
        loadingDiv.style.zIndex = '9999';
        loadingDiv.innerHTML = '<div style="background: white; padding: 20px; border-radius: 10px;"><i class="fas fa-spinner fa-spin" style="margin-right: 10px;"></i> Generating PDF...</div>';
        document.body.appendChild(loadingDiv);

        // Fetch teacher allocation data
        try {
            const response = await fetch('get_teacher_allocations.php');
            const data = await response.json();
            
            if (data.success) {
                createTeacherAllocationPdf(data.teachers);
            } else {
                throw new Error(data.message || 'Failed to get teacher allocation data');
            }
        } catch (error) {
            console.error('Error fetching teacher allocation data:', error);
            alert('Failed to fetch teacher allocation data: ' + error.message);
        }
        
        // Remove loading indicator
        document.body.removeChild(loadingDiv);
    } catch (error) {
        console.error('Error generating PDF:', error);
        alert('An error occurred while generating the PDF');
    }
}

function createTeacherAllocationPdf(teachers) {
    // Initialize jsPDF
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    
    // Document properties
    doc.setProperties({
        title: 'KMCE - Teacher Room Allocation Report',
        subject: 'Teacher Room Allocations',
        author: 'KMCE Admin System',
        keywords: 'teacher, allocation, rooms, exam'
    });
    
    // Define colors
    const primaryColor = [41, 98, 255];
    const secondaryColor = [0, 48, 135];
    const lightGray = [240, 240, 240];
    const borderColor = [200, 200, 200];
    
    // Add logo/header area
    doc.setFillColor(secondaryColor[0], secondaryColor[1], secondaryColor[2]);
    doc.rect(0, 0, doc.internal.pageSize.getWidth(), 40, 'F');
    
    // Add title
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(20);
    doc.setTextColor(255, 255, 255);
    doc.text('KMCE - Teacher Room Allocation Report', doc.internal.pageSize.getWidth() / 2, 20, { align: 'center' });
    
    doc.setFontSize(12);
    doc.text('Examination Management System', doc.internal.pageSize.getWidth() / 2, 30, { align: 'center' });
    
    // Add date
    doc.setFont('helvetica', 'italic');
    doc.setFontSize(10);
    doc.setTextColor(0, 0, 0);
    const currentDate = new Date().toLocaleString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: 'numeric',
        minute: 'numeric',
        hour12: true
    });
    doc.text(`Generated on: ${currentDate}`, doc.internal.pageSize.getWidth() - 15, 50, { align: 'right' });
    
    // Add summary information box
    doc.setDrawColor(borderColor[0], borderColor[1], borderColor[2]);
    doc.setFillColor(250, 250, 250);
    doc.roundedRect(15, 55, 180, 25, 2, 2, 'FD');
    
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(12);
    doc.text('ALLOCATION SUMMARY', 105, 65, { align: 'center' });
    
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(11);
    
    // Count assigned and unassigned teachers
    const assignedTeachers = teachers.filter(t => t.room_num && t.room_num.trim() !== '').length;
    const unassignedTeachers = teachers.length - assignedTeachers;
    
    // Add summary info in structured layout
    doc.text(`Total Teachers: ${teachers.length}`, 25, 75);
    doc.text(`Assigned Rooms: ${assignedTeachers}`, 105, 75);
    doc.text(`Unassigned: ${unassignedTeachers}`, 175, 75, { align: 'right' });
    
    // Create table for teachers
    const headers = ['S.No', 'TEACHER ID', 'NAME', 'ROOM NO', 'FLOOR'];
    let tableY = 90;
    
    // Define column widths - ensure the table fits within page width
    const colWidths = [15, 30, 60, 35, 40];
    const tableWidth = colWidths.reduce((a, b) => a + b, 0);
    const margin = 15;
    const startX = margin;
    
    // Draw table headers with blue background
    doc.setFillColor(primaryColor[0], primaryColor[1], primaryColor[2]);
    doc.setTextColor(255, 255, 255);
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(10);
    
    // Draw header background as a single rectangle
    doc.rect(startX, tableY, tableWidth, 10, 'F');
    
    // Draw header text
    let currentX = startX;
    headers.forEach((header, i) => {
        doc.text(header, currentX + colWidths[i]/2, tableY + 6, { align: 'center' });
        currentX += colWidths[i];
    });
    
    tableY += 10;
    
    // Draw table rows
    doc.setTextColor(0, 0, 0);
    doc.setFont('helvetica', 'normal');
    
    if (teachers.length > 0) {
        teachers.forEach((teacher, index) => {
            const rowHeight = 8;
            
            // Set alternating row background
            if (index % 2 === 0) {
                doc.setFillColor(255, 255, 255);
            } else {
                doc.setFillColor(lightGray[0], lightGray[1], lightGray[2]);
            }
            
            // Draw row background for full width
            doc.rect(startX, tableY, tableWidth, rowHeight, 'F');
            
            // Determine floor based on room number prefix
            const roomNum = teacher.room_num || '';
            const prefix = roomNum.substr(0, 2).toUpperCase();
            let floor = "Unknown";
            
            // Determine floor based on prefix
            switch (prefix) {
                case "FF":
                    floor = "First Floor";
                    break;
                case "SF":
                    floor = "Second Floor";
                    break;
                case "FS":
                    floor = "Finishing School Ground Floor";
                    break;
                case "SH":
                    floor = "Seminar Hall First Floor";
                    break;
                default:
                    floor = "Unknown Floor";
            }
            
            // Draw cell borders for the entire row
            doc.setDrawColor(0);
            doc.rect(startX, tableY, colWidths[0], rowHeight, 'S'); // S.No cell
            doc.rect(startX + colWidths[0], tableY, colWidths[1], rowHeight, 'S'); // Teacher ID cell
            doc.rect(startX + colWidths[0] + colWidths[1], tableY, colWidths[2], rowHeight, 'S'); // Name cell
            doc.rect(startX + colWidths[0] + colWidths[1] + colWidths[2], tableY, colWidths[3], rowHeight, 'S'); // Room No cell
            doc.rect(startX + colWidths[0] + colWidths[1] + colWidths[2] + colWidths[3], tableY, colWidths[4], rowHeight, 'S'); // Floor cell
            
            // Add cell content at the correct positions
            doc.text(String(index + 1), startX + colWidths[0]/2, tableY + rowHeight/2 + 2, { align: 'center' }); // S.No
            doc.text(teacher.teacher_id || 'N/A', startX + colWidths[0] + colWidths[1]/2, tableY + rowHeight/2 + 2, { align: 'center' }); // Teacher ID
            doc.text(teacher.teacher_name || 'N/A', startX + colWidths[0] + colWidths[1] + 5, tableY + rowHeight/2 + 2, { align: 'left' }); // Name
            doc.text(roomNum || 'N/A', startX + colWidths[0] + colWidths[1] + colWidths[2] + colWidths[3]/2, tableY + rowHeight/2 + 2, { align: 'center' }); // Room No
            doc.text(floor, startX + colWidths[0] + colWidths[1] + colWidths[2] + colWidths[3] + 5, tableY + rowHeight/2 + 2, { align: 'left' }); // Floor
            
            tableY += rowHeight;
            
            // Add a new page if needed
            if (tableY > doc.internal.pageSize.getHeight() - 30 && index < teachers.length - 1) {
                addPageWithHeader(doc);
                tableY = 50;
            }
        });
    } else {
        // No teachers message
        doc.setFillColor(255, 255, 255);
        doc.rect(startX, tableY, tableWidth, 10, 'F');
        doc.setFont('helvetica', 'italic');
        doc.text('No teacher allocations found.', startX + tableWidth/2, tableY + 6, { align: 'center' });
        tableY += 10;
    }
    
    // Add footer
    addFooter(doc);
    
    // Output the PDF
    doc.save('teacher_room_allocations.pdf');
}

// Helper function to add header to new pages
function addPageWithHeader(doc) {
    doc.addPage();
    
    doc.setFillColor(0, 48, 135);
    doc.rect(0, 0, doc.internal.pageSize.getWidth(), 25, 'F');
    
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(14);
    doc.setTextColor(255, 255, 255);
    doc.text('KMCE - Teacher Room Allocation Report', doc.internal.pageSize.getWidth() / 2, 15, { align: 'center' });
}

// Helper function to add footer
function addFooter(doc) {
    // Get the page count
    const pageCount = doc.internal.getNumberOfPages();
    
    // For each page
    for (let i = 1; i <= pageCount; i++) {
        doc.setPage(i);
        
        // Add line
        const pageHeight = doc.internal.pageSize.getHeight();
        doc.setDrawColor(0, 48, 135);
        doc.setLineWidth(0.5);
        doc.line(15, pageHeight - 15, doc.internal.pageSize.getWidth() - 15, pageHeight - 15);
        
        // Add footer text
        doc.setFont('helvetica', 'italic');
        doc.setFontSize(8);
        doc.setTextColor(0, 0, 0);
        doc.text('This is an official document of KMCE Room Allocation System.', 15, pageHeight - 10);
        
        // Add page number
        doc.text(`Page ${i} of ${pageCount}`, doc.internal.pageSize.getWidth() - 15, pageHeight - 10, { align: 'right' });
    }
} 