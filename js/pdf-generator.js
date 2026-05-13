// Function to generate PDF of student allocations
async function generatePdf() {
    try {
        // Get room number and title
        const roomInput = document.querySelector('input[name="roomNumber"]');
        const roomNumber = roomInput ? roomInput.value : '';
        
        if (!roomNumber) {
            alert('Room number not found. Please try again.');
            return;
        }
        
        // Get room title and capacity information
        const roomTitle = document.getElementById('room-title') ? 
            document.getElementById('room-title').textContent : 
            `Room ${roomNumber}`;
        
        const currentCapacityText = document.getElementById('currentCapacity').textContent;
        const totalCapacityText = document.getElementById('totalCapacity').textContent;
        const currentStudents = parseInt(currentCapacityText.replace('Current Students: ', ''));
        const maxStudents = parseInt(totalCapacityText.replace('Maximum Students: ', ''));
        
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

        // Fetch student data for this room
        try {
            const response = await fetch(`get_room_students.php?room=${roomNumber}`);
            const data = await response.json();
            
            if (data.success) {
                createPdfFromData(roomNumber, roomTitle, currentStudents, maxStudents, data.students);
            } else {
                throw new Error(data.message || 'Failed to get student data');
            }
        } catch (error) {
            console.error('Error fetching student data:', error);
            // If API fails, create PDF with a message
            createPdfFromData(roomNumber, roomTitle, currentStudents, maxStudents, []);
        }
        
        // Remove loading indicator
        document.body.removeChild(loadingDiv);
    } catch (error) {
        console.error('Error generating PDF:', error);
        alert('An error occurred while generating the PDF');
    }
}

function createPdfFromData(roomNumber, roomTitle, currentStudents, maxStudents, students) {
    // Initialize jsPDF
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    
    // Document properties
    doc.setProperties({
        title: 'KMCE - Student Room Allocation Report',
        subject: 'Student Room Allocations',
        author: 'KMCE Admin System',
        keywords: 'student, allocation, rooms, exam'
    });
    
    // Define colors
    const primaryColor = [41, 98, 255]; // Blue for header backgrounds
    const secondaryColor = [0, 48, 135]; // Dark blue for main header
    const lightGray = [240, 240, 240]; // For alternating rows
    const borderColor = [200, 200, 200];
    
    // Add logo/header area
    doc.setFillColor(secondaryColor[0], secondaryColor[1], secondaryColor[2]);
    doc.rect(0, 0, doc.internal.pageSize.getWidth(), 40, 'F');
    
    // Add title with room number directly in the title
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(20);
    doc.setTextColor(255, 255, 255);
    doc.text(`KMCE - Room ${roomNumber} - Student Allocation Report`, doc.internal.pageSize.getWidth() / 2, 20, { align: 'center' });
    
    doc.setFontSize(12);
    doc.text(`Examination Management System`, doc.internal.pageSize.getWidth() / 2, 30, { align: 'center' });
    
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
    
    // Add room capacity information box
    doc.setDrawColor(borderColor[0], borderColor[1], borderColor[2]);
    doc.setFillColor(250, 250, 250);
    doc.roundedRect(15, 55, 180, 25, 2, 2, 'FD');
    
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(12);
    doc.text(`ALLOCATION SUMMARY - ROOM ${roomNumber}`, doc.internal.pageSize.getWidth() / 2, 65, { align: 'center' });
    
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(11);
    
    // Calculate and show percentage
    const percentage = Math.round((currentStudents / maxStudents) * 100);
    
    // Add summary info in structured layout
    doc.text(`Room Capacity: ${maxStudents}`, 25, 75);
    doc.text(`Current Students: ${currentStudents}`, 105, 75);
    doc.text(`Occupancy: ${percentage}%`, 175, 75, { align: 'right' });
    
    // Create table for students
    const headers = ['S.No', 'STUDENT ID', 'BRANCH', 'YEAR', 'SEMESTER'];
    let tableY = 90;
    
    // Define column widths - ensure the table fits within page width
    const colWidths = [15, 45, 45, 40, 35];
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
    
    if (students.length > 0) {
        students.forEach((student, index) => {
            const rowHeight = 8;
            
            // Set alternating row background
            if (index % 2 === 0) {
                doc.setFillColor(255, 255, 255);
            } else {
                doc.setFillColor(lightGray[0], lightGray[1], lightGray[2]);
            }
            
            // Draw row background for full width
            doc.rect(startX, tableY, tableWidth, rowHeight, 'F');
            
            // Format the year with ordinal suffix
            const yearSuffix = getOrdinalSuffix(student.year);
            const yearFormatted = `${student.year}${yearSuffix} Year`;
            
            // Draw cell borders for the entire row
            doc.setDrawColor(0);
            doc.rect(startX, tableY, colWidths[0], rowHeight, 'S'); // S.No cell
            doc.rect(startX + colWidths[0], tableY, colWidths[1], rowHeight, 'S'); // ID cell
            doc.rect(startX + colWidths[0] + colWidths[1], tableY, colWidths[2], rowHeight, 'S'); // Branch cell
            doc.rect(startX + colWidths[0] + colWidths[1] + colWidths[2], tableY, colWidths[3], rowHeight, 'S'); // Year cell
            doc.rect(startX + colWidths[0] + colWidths[1] + colWidths[2] + colWidths[3], tableY, colWidths[4], rowHeight, 'S'); // Semester cell
            
            // Add cell content at the correct positions
            doc.text(String(index + 1), startX + colWidths[0]/2, tableY + rowHeight/2 + 2, { align: 'center' }); // S.No
            doc.text(student.student_id, startX + colWidths[0] + 5, tableY + rowHeight/2 + 2, { align: 'left' }); // ID
            doc.text(student.class.toUpperCase(), startX + colWidths[0] + colWidths[1] + colWidths[2]/2, tableY + rowHeight/2 + 2, { align: 'center' }); // Branch
            doc.text(yearFormatted, startX + colWidths[0] + colWidths[1] + colWidths[2] + colWidths[3]/2, tableY + rowHeight/2 + 2, { align: 'center' }); // Year
            doc.text(`Semester ${student.semester}`, startX + colWidths[0] + colWidths[1] + colWidths[2] + colWidths[3] + colWidths[4]/2, tableY + rowHeight/2 + 2, { align: 'center' }); // Semester
            
            tableY += rowHeight;
            
            // Add a new page if needed
            if (tableY > doc.internal.pageSize.getHeight() - 30 && index < students.length - 1) {
                addStudentPageHeader(doc, roomTitle, roomNumber);
                tableY = 50;
            }
        });
    } else {
        // No students message
        doc.setFillColor(255, 255, 255);
        doc.rect(startX, tableY, tableWidth, 10, 'F');
        doc.setFont('helvetica', 'italic');
        doc.text('No students currently assigned to this room.', startX + tableWidth/2, tableY + 6, { align: 'center' });
        tableY += 10;
    }
    
    // Add footer
    addFooter(doc, roomNumber);
    
    // Output the PDF
    doc.save(`room_${roomNumber}_allocation.pdf`);
}

// Helper function to add header to new pages
function addStudentPageHeader(doc, roomTitle, roomNumber) {
    doc.addPage();
    
    doc.setFillColor(0, 48, 135);
    doc.rect(0, 0, doc.internal.pageSize.getWidth(), 25, 'F');
    
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(14);
    doc.setTextColor(255, 255, 255);
    doc.text(`KMCE - Room ${roomNumber} Student Allocation Report`, doc.internal.pageSize.getWidth() / 2, 15, { align: 'center' });
}

// Helper function to add footer
function addFooter(doc, roomNumber) {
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

// Helper function to get ordinal suffix
function getOrdinalSuffix(number) {
    const n = parseInt(number);
    if (!Number.isInteger(n)) return '';
    
    if ([11, 12, 13].includes(n % 100)) {
        return 'th';
    }
    
    switch (n % 10) {
        case 1: return 'st';
        case 2: return 'nd';
        case 3: return 'rd';
        default: return 'th';
    }
} 